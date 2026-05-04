<?php declare(strict_types = 1); ?>
window.widget_form = new class extends CWidgetForm {
    _form;
    _multiselect;
    _container;
    _hiddenField;

    init() {
        this._form = document.getElementById('widget-dialogue-form');
        this._multiselect = jQuery('#itemids_'); 
        this._container = document.getElementById('custom-names-container');
        this._hiddenField = document.getElementsByName('custom_names_json')[0];
        
        this._multiselect.on('change', () => this.updateRows());
        
        this.updateRows();
        this.ready();
    }

    saveAll() {
        const data = {}; 
        const rows = this._container.querySelectorAll('.item-setting-row');
        rows.forEach(row => {
            const nameInput = row.querySelector('.custom-name-input');
            if (nameInput) {
                data[row.dataset.itemid] = nameInput.value.trim();
            }
        });
        
        this._hiddenField.value = JSON.stringify(data);
        jQuery(this._hiddenField).trigger('change');
    }

    updateRows() {
        const selectedItems = this._multiselect.multiSelect('getData'); 
        let savedNames = {};
        try {
            savedNames = JSON.parse(this._hiddenField.value || '{}');
        } catch (e) { savedNames = {}; }

        this._container.innerHTML = '';
        
        selectedItems.forEach(item => {
            const id = item.id;
            const row = document.createElement('div');
            row.className = 'item-setting-row';
            row.dataset.itemid = id;
            row.style = 'margin-bottom: 5px; display: flex; align-items: center; gap: 10px; background: rgba(0,0,0,0.05); padding: 5px; border-radius: 3px;';

            const nameLabel = document.createElement('div');
            nameLabel.innerText = item.name;
            nameLabel.style = 'flex: 1; font-size: 11px; color: #777; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;';

            const nameInput = document.createElement('input');
            nameInput.type = 'text';
            nameInput.className = 'custom-name-input input';
            nameInput.value = savedNames[id] || '';
            nameInput.placeholder = 'Custom name...';
            nameInput.style = 'flex: 2;';

            nameInput.addEventListener('input', () => this.saveAll());

            row.appendChild(nameLabel);
            row.appendChild(nameInput);
            this._container.appendChild(row);
        });
        
        this.saveAll();
    }
};
