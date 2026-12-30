<?php declare(strict_types=1);

namespace Base3\XrmCommunication\Test;

use Base3\XrmCommunication\Api\IXrmCommunicationSource;
use Base3\CommunicationFoundation\Model\CommunicationAccount;
use DateTimeImmutable;
use Base3\XrmCommunication\Dto\XrmGallery;
use Base3\XrmCommunication\Dto\XrmPhoto;
use Base3\XrmCommunication\Service\XrmCommunicationCatalog;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class XrmCommunicationCatalogTest extends TestCase {

	public function testExplicitReleaseSharedContentAndStableSourceIdentity(): void {
		$a = str_repeat('a',32);
		$b = str_repeat('b',32);
		$c = str_repeat('c',32);
		$f = str_repeat('f',32);
		$g = str_repeat('e',32);
		$release = ['communication_publish'];
		$date = '2025-02-14 00:50:17';
		$galleries = [
			$a => new XrmGallery($a,'Dancer','Bio','Photography',$date,$release,[$f,$g,$f],'dancer','/v/dancer'),
			$b => new XrmGallery($b,'Location','','Photography',$date,$release,[$f],'location','/v/location'),
			$c => new XrmGallery($c,'Private','','Photography',$date,[],[$f],'private','/v/private')
		];
		$photos = [
			$f => new XrmPhoto($f,'Sofia',"# Heading\n\n**Description**",'Image alt',$date,'2025-04-21 22:37:28',$release,'/view.php?id='.$f,'/v/'.$f.'/image.jpg','image/jpeg'),
			$g => new XrmPhoto($g,'Unreleased','','',$date,'',[],'/view.php?id='.$g,'/v/'.$g.'/image.jpg','image/jpeg')
		];
		$source = $this->createMock(IXrmCommunicationSource::class);
		$source->method('read')->willReturnCallback(static fn($read) => $read());
		$source->method('getGalleries')->willReturnCallback(static function() use (&$galleries) { return array_values($galleries); });
		$source->method('getGallery')->willReturnCallback(static function($id) use (&$galleries) { return $galleries[$id] ?? null; });
		$source->method('getPhoto')->willReturnCallback(static function($id) use (&$photos) { return $photos[$id] ?? null; });
		$catalog = new XrmCommunicationCatalog($source);
		self::assertCount(2,$catalog->getAccounts());
		self::assertNull($catalog->getAccount('xrm_'.$c));
		$account = $catalog->getAccount('xrm_'.$a);
		self::assertSame('dancer',$account->getPreferredUsername());
		self::assertSame('/v/dancer',$account->getProfileUrl());
		self::assertSame('Dancer | Photography',$account->getName());
		self::assertSame('/v/'.$f.'/image.jpg',$account->getAvatar()->getSource());
		$posts = $catalog->getPosts('xrm_'.$a);
		self::assertCount(1,$posts);
		$post = $posts[0];
		self::assertSame($f,$post->getId());
		self::assertSame('xrm:'.$f,$post->getContentId());
		self::assertSame($post->getContentId(),$catalog->getPost('xrm_'.$b,$f)->getContentId());
		self::assertNotSame($post->getAccountId(),$catalog->getPost('xrm_'.$b,$f)->getAccountId());
		self::assertSame("Heading\n\nDescription",$post->getPost()->getCaption());
		self::assertSame('Image alt',$post->getPost()->getMedia()[0]->getAltText());
		self::assertSame([], $post->getPost()->getTags());
		self::assertSame($date,$post->getPublishedAt()->format('Y-m-d H:i:s'));
		self::assertSame('2025-04-21 22:37:28',$post->getUpdatedAt()->format('Y-m-d H:i:s'));
		self::assertNull($catalog->getPost('xrm_'.$a,$g));
		self::assertNull($catalog->getPost('xrm_'.$c,$f));
		unset($photos[$f]);
		self::assertSame([], $catalog->getPosts('xrm_'.$a));
		self::assertNull($catalog->getAccount('xrm_'.$a)->getAvatar());
		unset($galleries[$a]);
		self::assertNull($catalog->getAccount('xrm_'.$a));
	}


	public function testMasterPortfolioAndReciprocalMentions(): void {
		$a = str_repeat('a',32);
		$b = str_repeat('b',32);
		$c = str_repeat('c',32);
		$d = str_repeat('d',32);
		$e = str_repeat('e',32);
		$f = str_repeat('f',32);
		$release = ['communication_publish'];
		$date = '2025-02-14 00:50:17';
		$galleries = [
			$a => new XrmGallery($a,'Dancer','','Studio',$date,$release,[$f],'dancer','/v/dancer'),
			$b => new XrmGallery($b,'Location','','Studio',$date,$release,[$f],'location','/v/location'),
			$c => new XrmGallery($c,'Private','','Studio',$date,[],[$f],'private','/v/private'),
			$d => new XrmGallery($d,'Shooting','','Studio',$date,$release,[$f],'shooting','/v/shooting'),
			$e => new XrmGallery($e,'Non reciprocal','','Studio',$date,$release,[$f],'other','/v/other')
		];
		$photo = new XrmPhoto($f,'Sofia','Caption','Alt',$date,'',$release,'/view.php?id='.$f,'/v/'.$f.'/image.jpg','image/jpeg',[$a,$b,$c,$d],['balletphotography','ballerina','ballet']);
		$master = new CommunicationAccount('studio','Studio','',new DateTimeImmutable($date),null,null,'studio','/');
		$source = $this->createMock(IXrmCommunicationSource::class);
		$source->method('read')->willReturnCallback(static fn($read) => $read());
		$source->method('getGalleries')->willReturnCallback(static function() use (&$galleries) { return array_values($galleries); });
		$source->method('getGallery')->willReturnCallback(static function($id) use (&$galleries) { return $galleries[$id] ?? null; });
		$source->method('getPhoto')->willReturnCallback(static fn($id) => $id === $f ? $photo : null);
		$source->method('getMasterAccount')->willReturnCallback(static function() use (&$master) { return $master; });
		$catalog = new XrmCommunicationCatalog($source);
		self::assertCount(1,$catalog->getPosts('studio'));
		self::assertSame(['xrm_'.$a,'xrm_'.$b,'xrm_'.$d],$catalog->getPost('studio',$f)->getRelatedAccountIds());
		self::assertSame(['xrm_'.$b,'xrm_'.$d,'studio'],$catalog->getPost('xrm_'.$a,$f)->getRelatedAccountIds());
		self::assertSame(['xrm_'.$a,'xrm_'.$d,'studio'],$catalog->getPost('xrm_'.$b,$f)->getRelatedAccountIds());
		self::assertSame(['balletphotography','ballerina','ballet'],$catalog->getPost('studio',$f)->getPost()->getTags());
		self::assertSame(['xrm_'.$a,'xrm_'.$b,'studio'],$catalog->getPost('xrm_'.$d,$f)->getRelatedAccountIds());
		self::assertSame([],$catalog->getPost('xrm_'.$e,$f)->getRelatedAccountIds());
		unset($galleries[$b],$galleries[$d]);
		self::assertSame(['xrm_'.$a],$catalog->getPost('studio',$f)->getRelatedAccountIds());
		self::assertSame(['studio'],$catalog->getPost('xrm_'.$a,$f)->getRelatedAccountIds());
		$master = null;
		self::assertSame([],$catalog->getPost('xrm_'.$a,$f)->getRelatedAccountIds());
		self::assertSame([],$catalog->getPosts('studio'));
		self::assertNull($catalog->getPost('studio',$f));
	}

	public function testProfileRelationsFollowReleaseAndReciprocalAllocations(): void {
		$a = str_repeat('a',32);
		$b = str_repeat('b',32);
		$c = str_repeat('c',32);
		$d = str_repeat('d',32);
		$date = '2025-02-14 00:50:17';
		$release = ['communication_publish'];
		$gallery = static fn($uuid,$tags,$ids) => new XrmGallery($uuid,$uuid,'Bio','Studio',$date,$tags,$ids,$uuid,'/v/'.$uuid);
		$galleries = [
			$a => $gallery($a,$release,[$b,$c,$d]),
			$b => $gallery($b,[],[$a]),
			$c => $gallery($c,$release,[]), // one-way allocation is not a mutual relationship
			$d => $gallery($d,$release,[$a])
		];
		$tags = ['balletphotography','ballerina','ballet'];
		$source = $this->createMock(IXrmCommunicationSource::class);
		$source->method('read')->willReturnCallback(static fn($read) => $read());
		$source->method('getGallery')->willReturnCallback(static function($id) use (&$galleries) { return $galleries[$id] ?? null; });
		$source->method('getProfileHashtags')->willReturn($tags);
		$catalog = new XrmCommunicationCatalog($source);
		self::assertSame($tags,$catalog->getAccountMetadata('xrm_'.$a)->hashtags);
		self::assertSame(['xrm_'.$d],$catalog->getAccountMetadata('xrm_'.$a)->relatedAccountIds);
		self::assertNull($catalog->getAccountMetadata('xrm_'.$b));
		$galleries[$b] = $gallery($b,$release,[$a]);
		self::assertSame(['xrm_'.$b,'xrm_'.$d],$catalog->getAccountMetadata('xrm_'.$a)->relatedAccountIds);
		self::assertSame(['xrm_'.$a],$catalog->getAccountMetadata('xrm_'.$b)->relatedAccountIds);
		$galleries[$b] = $gallery($b,$release,[]);
		self::assertSame(['xrm_'.$d],$catalog->getAccountMetadata('xrm_'.$a)->relatedAccountIds);
		self::assertSame([],$catalog->getAccountMetadata('xrm_'.$b)->relatedAccountIds);
		$galleries[$d] = $gallery($d,[],[$a]);
		self::assertSame([],$catalog->getAccountMetadata('xrm_'.$a)->relatedAccountIds);
		self::assertNull($catalog->getAccountMetadata('xrm_'.$d));
	}

	public function testUnavailableSourceIsNotAnEmptyCatalog(): void {
		$source = $this->createMock(IXrmCommunicationSource::class);
		$source->method('read')->willThrowException(new RuntimeException('Source incomplete'));
		$this->expectException(RuntimeException::class);
		(new XrmCommunicationCatalog($source))->getAccounts();
	}
}
