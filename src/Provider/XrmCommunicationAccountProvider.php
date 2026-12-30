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

use Base3\CommunicationFoundation\Api\ICommunicationAccount;
use Base3\CommunicationFoundation\Dto\CommunicationAccountMetadata;
use Base3\CommunicationFoundation\Base\AbstractCommunicationAccountProvider;
use Base3\XrmCommunication\Service\XrmCommunicationCatalog;

final class XrmCommunicationAccountProvider extends AbstractCommunicationAccountProvider {

	public function __construct(private readonly XrmCommunicationCatalog $catalog) {}

	public static function getName(): string { return 'xrmcommunicationaccountprovider'; }

	public function getAccounts(): iterable { return $this->catalog->getAccounts(); }
	public function getAccount(string $id): ?ICommunicationAccount { return $this->catalog->getAccount($id); }
	public function getAccountMetadata(string $id): ?CommunicationAccountMetadata { return $this->catalog->getAccountMetadata($id); }
}
