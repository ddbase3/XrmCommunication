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

/** Only public gallery metadata and direct relation IDs; never private contact data. */
final class XrmGallery {

	/** @param string[] $tags Native XRM release flags. @param string[] $photoIds Direct relation candidates, not transitive relations. */
	public function __construct(
		public readonly string $uuid,
		public readonly string $name,
		public readonly string $description,
		public readonly string $publisherName,
		public readonly string $created,
		public readonly array $tags,
		public readonly array $photoIds,
		public readonly ?string $prettyName,
		public readonly string $publicUrl
	) {}
}
