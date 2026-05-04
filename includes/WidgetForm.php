<?php declare(strict_types=0);

namespace Modules\NetworkSpeed\Includes;

use Modules\NetworkSpeed\Widget;
use Zabbix\Widgets\{CWidgetField, CWidgetForm};
use Zabbix\Widgets\Fields\{CWidgetFieldMultiSelectItem, CWidgetFieldTextArea, CWidgetFieldTextBox};

class WidgetForm extends CWidgetForm {
    public function addFields(): self {
        return $this
            ->addField(
                (new CWidgetFieldMultiSelectItem('itemids', _('Items')))
                    ->setFlags(CWidgetField::FLAG_NOT_EMPTY | CWidgetField::FLAG_LABEL_ASTERISK)
            )
            ->addField(
                new CWidgetFieldTextArea('custom_names_json')
                    ->setMaxLength(65535)
            )
            ->addField(
                new CWidgetFieldTextBox('min_val', _('Min value (e.g. 0)'))
            )
            ->addField(
                new CWidgetFieldTextBox('max_val', _('Max value (e.g. 1000)'))
            );
    }
}
