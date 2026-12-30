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

namespace Base3\XrmCommunication\Provider;

use Base3\CommunicationFoundation\Api\ICommunicationPublishedPost;
use Base3\CommunicationFoundation\Base\AbstractCommunicationPostProvider;
use Base3\XrmCommunication\Service\XrmCommunicationCatalog;

final class XrmCommunicationPostProvider extends AbstractCommunicationPostProvider {

	public function __construct(private readonly XrmCommunicationCatalog $catalog) {}

	public static function getName(): string { return 'xrmcommunicationpostprovider'; }

	public function getPosts(string $accountId): iterable { return $this->catalog->getPosts($accountId); }
	public function getPost(string $accountId, string $id): ?ICommunicationPublishedPost { return $this->catalog->getPost($accountId, $id); }
}
