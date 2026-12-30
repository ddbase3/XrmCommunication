<?php declare(strict_types=1);

/***********************************************************************
 * This file is part of XrmCommunication for BASE3 Framework.
 *
 * Supplies communication content from the existing public XRM projection.
 * Developed by Daniel Dahme
 * Licensed under GPL-3.0-or-later
 * https://base3.de
 * https://github.com/ddbase3/XrmCommunication
 **********************************************************************/

namespace Base3\XrmCommunication\Service;

use Base3\XrmCommunication\Api\IXrmCommunicationSource;
use Base3\XrmCommunication\Dto\XrmGallery;
use Base3\XrmCommunication\Dto\XrmPhoto;
use Base3\CommunicationFoundation\Api\ICommunicationAccount;
use Base3\CommunicationFoundation\Dto\CommunicationAccountMetadata;
use Base3\CommunicationFoundation\Api\ICommunicationPublishedPost;
use Base3\CommunicationFoundation\Model\CommunicationAccount;
use Base3\CommunicationFoundation\Model\CommunicationPost;
use Base3\CommunicationFoundation\Model\CommunicationPostMedia;
use Base3\CommunicationFoundation\Model\CommunicationPublishedPost;
use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;

/** Single mapping and release policy for both discoverable communication providers. */
final class XrmCommunicationCatalog {

	public const RELEASE_TAG = 'communication_publish';

	public function __construct(private readonly IXrmCommunicationSource $source) {}

	public function getAccounts(): array {
		return $this->source->read(function() {
			$accounts = [];
			foreach ($this->source->getGalleries() as $gallery) {
				if (!$gallery instanceof XrmGallery) throw new RuntimeException('Invalid public XRM gallery.');
				if (!$this->released($gallery->tags)) continue;
				$account = $this->account($gallery);
				if (isset($accounts[$account->getId()])) throw new RuntimeException('Duplicate XRM gallery identity.');
				$accounts[$account->getId()] = $account;
			}
			$master = $this->master();
			if ($master !== null) {
				if (isset($accounts[$master->getId()])) throw new RuntimeException('Conflicting master account identity.');
				$accounts[$master->getId()] = $master;
			}
			return array_values($accounts);
		});
	}

	public function getAccount(string $id): ?ICommunicationAccount {
		$uuid = self::uuid($id);
		return $this->source->read(function() use ($uuid, $id) {
			if ($uuid === null) {
				$master = $this->master();
				return $master !== null && $master->getId() === $id ? $master : null;
			}
			$gallery = $this->releasedGallery($uuid);
			return $gallery === null ? null : $this->account($gallery);
		});
	}

	/** Recompute actual public relations at the existing source read boundary. */
	public function getAccountMetadata(string $id): ?CommunicationAccountMetadata {
		$uuid = self::uuid($id);
		return $this->source->read(function() use ($uuid, $id) {
			$master = $this->master();
			if ($uuid === null) {
				return $master !== null && $master->getId() === $id
					? new CommunicationAccountMetadata($this->source->getProfileHashtags()) : null;
			}
			$gallery = $this->releasedGallery($uuid);
			if ($gallery === null) return null;
			$related = [];
			foreach ($this->photoIds($gallery) as $candidate) {
				if ($candidate === $uuid) continue;
				// Direct reciprocal gallery allocations do not require a published photo.
				$target = $this->releasedGallery($candidate);
				if ($target !== null) {
					if (in_array($uuid, $this->photoIds($target), true)) $related['xrm_' . $candidate] = true;
					continue;
				}
				// A shared released photo is also a real relation, only when both sides
				// already pass the same reciprocal allocation policy used for posts.
				$photo = $this->releasedPhoto($candidate);
				if ($photo === null) continue;
				$owners = $this->relatedGalleries($photo);
				if (!in_array($id, $owners, true)) continue;
				foreach ($owners as $owner) if ($owner !== $id) $related[$owner] = true;
			}
			ksort($related, SORT_STRING);
			$ids = array_keys($related);
			if ($master !== null) $ids[] = $master->getId();
			return new CommunicationAccountMetadata($this->source->getProfileHashtags(), $ids);
		});
	}

	public function getPosts(string $accountId): array {
		$uuid = self::uuid($accountId);
		return $this->source->read(function() use ($uuid, $accountId) {
			$master = $this->master();
			$isMaster = $uuid === null && $master !== null && $master->getId() === $accountId;
			if ($uuid === null && !$isMaster) return [];
			if ($isMaster) {
				$ids = [];
				foreach ($this->source->getGalleries() as $gallery) {
					if (!$gallery instanceof XrmGallery) throw new RuntimeException('Invalid public XRM gallery.');
					if (!$this->released($gallery->tags)) continue;
					foreach ($this->photoIds($gallery) as $photoId) $ids[$photoId] = $photoId;
				}
				$ids = array_values($ids);
				sort($ids, SORT_STRING);
			} else {
				$gallery = $this->releasedGallery($uuid);
				if ($gallery === null) return [];
				$ids = $this->photoIds($gallery);
			}
			$posts = [];
			foreach ($ids as $photoId) {
				$photo = $this->releasedPhoto($photoId);
				if ($photo === null) continue;
				$related = $this->relatedGalleries($photo);
				if ($isMaster && !$related) continue;
				$posts[] = $this->post($accountId, $photo, $related, $master);
			}
			return $posts;
		});
	}

	public function getPost(string $accountId, string $postId): ?ICommunicationPublishedPost {
		$uuid = self::uuid($accountId);
		if (!self::validUuid($postId)) return null;
		return $this->source->read(function() use ($uuid, $accountId, $postId) {
			$master = $this->master();
			$isMaster = $uuid === null && $master !== null && $master->getId() === $accountId;
			if (!$isMaster) {
				if ($uuid === null) return null;
				$gallery = $this->releasedGallery($uuid);
				if ($gallery === null || !in_array($postId, $this->photoIds($gallery), true)) return null;
			}
			$photo = $this->releasedPhoto($postId);
			if ($photo === null) return null;
			$related = $this->relatedGalleries($photo);
			if ($isMaster && !$related) return null;
			return $this->post($accountId, $photo, $related, $master);
		});
	}

	private function master(): ?ICommunicationAccount {
		$account = $this->source->getMasterAccount();
		if ($account !== null && (str_starts_with($account->getId(), 'xrm_') ||
			!preg_match('/^[a-z0-9_]{1,64}$/D', $account->getId()) || ctype_digit($account->getId()))) {
			throw new RuntimeException('Invalid site-owned master account identity.');
		}
		return $account;
	}

	/** Related entries must be independently released and reciprocally linked to this photo. */
	private function relatedGalleries(XrmPhoto $photo): array {
		$related = [];
		foreach ($photo->galleryIds as $id) {
			if (!is_string($id) || !self::validUuid($id)) throw new RuntimeException('Invalid public relation identifier.');
			$gallery = $this->releasedGallery($id);
			if ($gallery === null || !in_array($photo->uuid, $this->photoIds($gallery), true)) continue;
			$related['xrm_' . $id] = 'xrm_' . $id;
		}
		ksort($related, SORT_STRING);
		return array_values($related);
	}

	private function releasedGallery(string $uuid): ?XrmGallery {
		$gallery = $this->source->getGallery($uuid);
		if ($gallery === null || !$this->released($gallery->tags)) return null;
		if ($gallery->uuid !== $uuid) throw new RuntimeException('Conflicting XRM gallery identity.');
		return $gallery;
	}

	private function releasedPhoto(string $uuid): ?XrmPhoto {
		$photo = $this->source->getPhoto($uuid);
		if ($photo === null || !$this->released($photo->tags)) return null;
		if ($photo->uuid !== $uuid) throw new RuntimeException('Conflicting XRM photo identity.');
		return $photo;
	}

	private function released(array $tags): bool {
		return in_array(self::RELEASE_TAG, $tags, true);
	}

	private static function validUuid(string $uuid): bool {
		return preg_match('/^[a-f0-9]{32}$/D', $uuid) === 1;
	}

	private static function uuid(string $id): ?string {
		return str_starts_with($id, 'xrm_') && self::validUuid(substr($id, 4)) ? substr($id, 4) : null;
	}

	private function photoIds(XrmGallery $gallery): array {
		$ids = [];
		foreach ($gallery->photoIds as $id) {
			if (!is_string($id) || !self::validUuid($id)) throw new RuntimeException('Invalid public relation identifier.');
			$ids[$id] = $id;
		}
		sort($ids, SORT_STRING);
		return $ids;
	}

	private function account(XrmGallery $gallery): ICommunicationAccount {
		if (!self::validUuid($gallery->uuid) || trim($gallery->name) === '' || trim($gallery->publisherName) === '') throw new RuntimeException('Invalid XRM gallery.');
		$id = 'xrm_' . $gallery->uuid;
		$handle = strtolower($gallery->prettyName ?? '');
		$handle = trim(preg_replace('/[^a-z0-9_]+/', '_', $handle) ?? '', '_');
		$handle = substr($handle, 0, 64);
		if ($handle === '' || ctype_digit($handle)) $handle = $id;
		$avatar = null;
		foreach ($this->photoIds($gallery) as $photoId) {
			$photo = $this->releasedPhoto($photoId);
			if ($photo === null) continue;
			$avatar = $this->media($photo);
			break;
		}
		$name = $gallery->name . ' | ' . $gallery->publisherName;
		return new CommunicationAccount($id, $name, self::plainText($gallery->description), $this->date($gallery->created), $avatar, null, $handle, $gallery->publicUrl);
	}

	private function post(string $accountId, XrmPhoto $photo, array $related, ?ICommunicationAccount $master): ICommunicationPublishedPost {
		$created = $this->date($photo->created);
		$changed = $photo->changed === '' || $photo->changed === '0000-00-00 00:00:00' ? null : $this->date($photo->changed);
		if ($changed !== null && $changed <= $created) $changed = null;
		$post = new CommunicationPost($photo->title, self::plainText($photo->description), $photo->publicUrl, $photo->hashtags, [$this->media($photo)]);
		// One-way legacy allocations may still display the photo, but are not a mutual mention.
		$isMaster = $master !== null && $accountId === $master->getId();
		if (!$isMaster && !in_array($accountId,$related,true)) $related = [];
		// The enabled master is linked only if this photo belongs to its released portfolio.
		if ($master !== null && $related) $related[] = $master->getId();
		$related = array_values(array_filter($related, static fn($id) => $id !== $accountId));
		return new CommunicationPublishedPost($photo->uuid, $accountId, $post, $created, $changed, false, 'xrm:' . $photo->uuid, $photo->publicUrl, $related);
	}

	private function media(XrmPhoto $photo): CommunicationPostMedia {
		$alt = self::plainText($photo->altText);
		if ($alt === '') $alt = self::plainText($photo->description);
		if ($alt === '') $alt = $photo->title;
		return new CommunicationPostMedia($photo->mediaUrl, 'image', $photo->mimeType, $photo->title, $alt);
	}

	/** XRM envelope timestamps are historical local instants, not nested file metadata. */
	private function date(string $value): DateTimeImmutable {
		$date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value, new DateTimeZone(date_default_timezone_get()));
		if ($date === false || $date->format('Y-m-d H:i:s') !== $value || $value < '1900-01-01 00:00:00') throw new RuntimeException('Invalid published XRM timestamp.');
		return $date;
	}

	/** Plain content input: preserve paragraphs, remove the existing heading/emphasis markup. */
	private static function plainText(string $text): string {
		$text = str_replace(["\r\n", "\r"], "\n", $text);
		$text = preg_replace('/^#{1,6}[ \t]+/m', '', $text) ?? $text;
		$text = preg_replace('/\*\*(.*?)\*\*/s', '$1', $text) ?? $text;
		$text = preg_replace('/(?<!\*)\*([^*\n]+)\*(?!\*)/', '$1', $text) ?? $text;
		return trim($text);
	}
}
