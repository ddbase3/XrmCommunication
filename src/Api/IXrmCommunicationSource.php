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

namespace Base3\XrmCommunication\Api;

use Base3\CommunicationFoundation\Api\ICommunicationAccount;
use Base3\XrmCommunication\Dto\XrmGallery;
use Base3\XrmCommunication\Dto\XrmPhoto;

/**
 * The project-owned, already public XRM projection. No private entity reads,
 * additional publication pipeline or remote reads are permitted here.
 */
interface IXrmCommunicationSource {

	/**
	 * Run a complete read against a coherent available public projection.
	 * The callback must consume any iterable while inside the read boundary.
	 * @param callable $read Callback returning materialized data.
	 * @return mixed The callback's result.
	 * @throws \RuntimeException On incomplete, inconsistent or unavailable source.
	 * Read-only; may hold a short shared publication lock, never invokes XRM.
	 */
	public function read(callable $read): mixed;

	/**
	 * Enumerate all currently website-public gallery records before the
	 * communication-specific release tag is applied.
	 * @return iterable<XrmGallery> Complete list, including accounts with no photos.
	 * @throws \RuntimeException Reading failed; never return a partial empty result.
	 */
	public function getGalleries(): iterable;

	/**
	 * The explicitly enabled, site-owned master account, if configured.
	 * @return ?ICommunicationAccount Null if disabled or absent. Its immutable
	 * source ID must differ from all gallery IDs (which begin with xrm_).
	 * The catalog assigns it only already released photos with at least one
	 * eligible, released reciprocal gallery relationship.
	 * @throws \RuntimeException On source/settings failure, never interpret failure as disabled.
	 */
	public function getMasterAccount(): ?ICommunicationAccount;

	/**
	 * @return string[] Site-owned public profile hashtags in display order, never native release flags.
	 * Read-only; independent of the selected account or photo.
	 * @throws \RuntimeException On unavailable configuration.
	 */
	public function getProfileHashtags(): array;

	/**
	 * @param string $uuid Exact lowercase XRM UUID (32 hex characters).
	 * @return ?XrmGallery Null only if absent or not eligible for public website display.
	 * @throws \RuntimeException On source failure.
	 */
	public function getGallery(string $uuid): ?XrmGallery;

	/**
	 * @param string $uuid Exact lowercase XRM UUID (32 hex characters).
	 * @return ?XrmPhoto Null if absent, denied, noindex or not yet locally publishable.
	 * @throws \RuntimeException On invalid or unavailable publication data.
	 * Invariant: returned media already has an authorized, locally available public URL.
	 */
	public function getPhoto(string $uuid): ?XrmPhoto;
}
