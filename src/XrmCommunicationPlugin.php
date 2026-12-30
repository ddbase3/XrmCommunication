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

namespace Base3\XrmCommunication;

use Base3\CoreFoundation\Api\IPlugin;
use Base3\CoreFoundation\Api\IContainer;
use Base3\CoreFoundation\Api\ICheck;
use Base3\XrmCommunication\Api\IXrmCommunicationSource;
use Base3\XrmCommunication\Service\XrmCommunicationCatalog;
use RuntimeException;

final class XrmCommunicationPlugin implements IPlugin, ICheck {

	public function __construct(private readonly IContainer $container) {}

	public static function getName(): string { return 'xrmcommunicationplugin'; }

	public function init() {
		$this->container
			->set(self::getName(), $this, IContainer::SHARED)
			->set(XrmCommunicationCatalog::class, function($c) {
				if (!$c->has(IXrmCommunicationSource::class)) throw new RuntimeException('Public XRM communication source is not configured.');
				$source = $c->get(IXrmCommunicationSource::class);
				if (!$source instanceof IXrmCommunicationSource) throw new RuntimeException('Public XRM communication source is unavailable.');
				return new XrmCommunicationCatalog($source);
			}, IContainer::SHARED | IContainer::NOOVERWRITE);
	}

	public function checkDependencies() {
		return ['public_xrm_source' => $this->container->has(IXrmCommunicationSource::class) ? 'Ok' : 'Missing'];
	}
}
