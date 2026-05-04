<?php declare(strict_types = 0);

/**
 * @var CView $this
 * @var array $data
 */

(new CWidgetFormView($data))
    ->addField(
        new CWidgetFieldMultiSelectItemView($data['fields']['itemids'])
    )
    ->addField(
        (new CWidgetFieldTextAreaView($data['fields']['custom_names_json']))
            ->addRowClass(ZBX_STYLE_DISPLAY_NONE)
    )
    ->addField(
        new CWidgetFieldTextBoxView($data['fields']['min_val'])
    )
    ->addField(
        new CWidgetFieldTextBoxView($data['fields']['max_val'])
    )
    ->addItem([
        new CLabel('Назва для елемента'),
        new CFormField((new CDiv())->setId('custom-names-container'))
    ])
    ->includeJsFile('widget.edit.js.php')
    ->initFormJs('widget_form.init();')
    ->show();
