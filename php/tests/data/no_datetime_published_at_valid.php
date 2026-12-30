<?php

declare(strict_types=1);

use App\Services\AdminCrud\Definition\Data\Projection;
use App\Services\AdminCrud\Definition\Record\RecordView;

$projection = new Projection;
$projection->published('published_at', 'admin/faqs.fields.published_at');
$projection->dateTime('created_at', 'admin.common_fields.created_at', nullable: true);
$projection->dateTime(descriptionKey: 'admin.common_fields.updated_at', name: 'updated_at', nullable: true);
$record = new RecordView;
$record->published('published_at');
$record->dateTime('created_at');
$callable = $record->dateTime(...);
