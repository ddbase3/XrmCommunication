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

namespace Base3\XrmCommunication\Dto;

/** Public photo metadata; contains no storage name, native ID or credentials. */
final class XrmPhoto {

	/**
	 * @param string[] $tags Native XRM flags, never interpreted as social hashtags.
	 * @param string[] $galleryIds Direct related entity UUIDs; the catalog verifies the reciprocal gallery relationship and release.
	 * @param string[] $hashtags Ordered, platform-neutral public editorial tags without leading #.
	 */
	public function __construct(
		public readonly string $uuid,
		public readonly string $title,
		public readonly string $description,
		public readonly string $altText,
		public readonly string $created,
		public readonly string $changed,
		public readonly array $tags,
		public readonly string $publicUrl,
		public readonly string $mediaUrl,
		public readonly string $mimeType,
		public readonly array $galleryIds = [],
		public readonly array $hashtags = []
	) {}
}
