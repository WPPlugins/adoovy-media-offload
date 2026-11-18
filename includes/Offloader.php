<?php

namespace Smart_Media_Offload;

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

use Smart_Media_Offload\Abstracts\S3_Provider;
use Smart_Media_Offload\Traits\OffloaderTrait;
use Smart_Media_Offload\Interfaces\ObserverInterface;
use Smart_Media_Offload\Observers\AttachmentUrlObserver;
use Smart_Media_Offload\Observers\AttachmentDeleteObserver;
use Smart_Media_Offload\Observers\OffloadStatusObserver;
use Smart_Media_Offload\Observers\AttachmentOffloadButtonObserver;
use Smart_Media_Offload\Observers\ImageSrcsetObserver;
use Smart_Media_Offload\Observers\ImageSrcsetMetaObserver;
use Smart_Media_Offload\Observers\AttachmentUploadObserver;
use Smart_Media_Offload\Observers\PostContentImageTagObserver;
use Smart_Media_Offload\Observers\GetAttachedFileObserver;
use Smart_Media_Offload\Observers\AttachmentUpdateObserver;
use Smart_Media_Offload\Observers\ThumbnailRegenerationObserver;
use Smart_Media_Offload\Observers\UniqueFilenameObserver;
use Smart_Media_Offload\Observers\MediaLibraryFilterObserver;
use Smart_Media_Offload\Observers\AttachmentDeleteLoadingObserver;
use Smart_Media_Offload\Observers\ImagifyCompatObserver;
use Smart_Media_Offload\Observers\EWWWCompatObserver;

class Offloader
{
	use OffloaderTrait;

	private static $instance = null;
	public $cloudProvider;
	private array $observers = [];
	private function __construct(S3_Provider $cloudProvider)
	{
		$this->cloudProvider = $cloudProvider;
	}

	public static function get_instance(S3_Provider $cloudProvider)
	{
		if (self::$instance === null) {
			self::$instance = new self($cloudProvider);
		}
		return self::$instance;
	}

	public function initializeHooks()
	{
		$this->attach(new AttachmentUploadObserver($this->cloudProvider));
		$this->attach(new ImageSrcsetObserver($this->cloudProvider));
		$this->attach(new ImageSrcsetMetaObserver($this->cloudProvider));
		$this->attach(new AttachmentUrlObserver($this->cloudProvider));
		$this->attach(new GetAttachedFileObserver());
		$this->attach(new OffloadStatusObserver($this->cloudProvider));
		$this->attach(new AttachmentOffloadButtonObserver($this->cloudProvider));
		$this->attach(new AttachmentDeleteObserver($this->cloudProvider));
		$this->attach(new AttachmentDeleteLoadingObserver());
		$this->attach(new PostContentImageTagObserver($this->cloudProvider));
		$this->attach(new ThumbnailRegenerationObserver($this->cloudProvider));
		$this->attach(new AttachmentUpdateObserver($this->cloudProvider));
		$this->attach(new UniqueFilenameObserver($this->cloudProvider));
		$this->attach(new MediaLibraryFilterObserver());
		$this->attach(new ImagifyCompatObserver($this->cloudProvider));
		$this->attach(new EWWWCompatObserver($this->cloudProvider));

		foreach ($this->observers as $observer) {
			$observer->register();
		}
	}

	public function attach(ObserverInterface $observer)
	{
		$this->observers[] = $observer;
	}

	public function detach(ObserverInterface $observer)
	{
		foreach ($this->observers as $key => $obs) {
			if ($obs === $observer) {
				unset($this->observers[$key]);
			}
		}
	}
}
