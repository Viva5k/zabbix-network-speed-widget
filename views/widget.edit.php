<?php declare(strict_types = 0);

use Modules\NetworkSpeed\Includes\WidgetForm;

/**
 * @var CView $this
 * @var array $data
 */

$form = new CWidgetFormView($data);

$form
    ->addField(
        new CWidgetFieldMultiSelectItemView($data['fields']['itemids'])
    )
    ->addField(
        new CWidgetFieldTextBoxView($data['fields']['min_val'])
    )
    ->addField(
        new CWidgetFieldTextBoxView($data['fields']['max_val'])
    )
    ->show();
