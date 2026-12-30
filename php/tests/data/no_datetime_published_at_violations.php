<?php

declare(strict_types=1);

use App\Services\AdminCrud\Definition\Data\Projection;
use App\Services\AdminCrud\Definition\Record\RecordView;

$projection = new Projection;
$projection->dateTime('published_at', 'admin/faqs.fields.published_at', nullable: true);
$projection->dateTime(descriptionKey: 'admin/faqs.fields.published_at', name: 'published_at', nullable: true);
$record = new RecordView;
$record->dateTime('published_at');
