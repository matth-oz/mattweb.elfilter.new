function OnFilterPropsTypesEdit(arParams){

    window.propsFilterHtmlEditor = new PropsFieldsTypesEditor(arParams); 

    console.log('arParams = ');
    console.log(arParams);
    BX.loadCSS([
        '/local/components/mattweb/elfilter.new/settings/settings.css',
    ]);
}


function PropsFieldsTypesEditor(arParams){
    let that = this;
    this.arParams = arParams;

    let arJsOptionsData = JSON.parse(arParams.propertyParams.DEFAULT);

    if (arJsOptionsData === null || this.arParams.data === ''){
        this.arParams.oInput.value = '';

        // нет данных для создания формы
        let errBlockHtml = `<div class="err-block">Свойства инфоблока не выбраны</div>`;
        this.arParams.oCont.innerHTML = errBlockHtml;
    }
    else{
        this.jsOptions = this.arParams.data.split('||');

        this.fieldTypes = arJsOptionsData['fieldTypes'];

        this.propsCanUseFields = arJsOptionsData['propsCanUseFields'];
        
        this.propsData = arJsOptionsData['propsData'];

        this.ibPropsCurVals = JSON.parse(this.arParams.propertyParams.CUR_VALUES);

        let paramsForm = document.createElement('form');
        paramsForm.id = 'ibp_fields_form';
        
        let errBlock = document.createElement('div');
        errBlock.id = 'err_list';
        paramsForm.append(errBlock);

        this.jsOptions.forEach(function(el){

            let curFrmItem = that.createFrmItem(el);
            paramsForm.append(curFrmItem);
        });

        let submButton = document.createElement('input');
        submButton.name = 'saveParams';
        submButton.type = 'submit';
        submButton.value = 'Сохранить поля';

        paramsForm.append(submButton);

        this.arParams.oCont.append(paramsForm);
        
        paramsForm.onsubmit = BX.delegate(this.prmsFrmSubmit, this);

        let selects = document.querySelectorAll('#ibp_fields_form select');

        // вначале очищаем sessionStorage
        if(sessionStorage.length > 0) sessionStorage.clear();

        selects.forEach(sel => {
            sel.addEventListener('change', (e) => {
                console.dir(sel.value);
                console.dir(sel.options[sel.selectedIndex].value);
                if(sel.value !== 0){
                    let errBlockEl = document.querySelector('#err_list');
                    errBlockEl.innerHTML = '';

                    // сохраняем
                    sessionStorage.setItem(sel.name, sel.value);
                }
            });

        });
    }
}

PropsFieldsTypesEditor.prototype.createFrmItem = function(itemKey){
    let itemWrap = document.createElement('label');
    itemWrap.className = 'frm-item';
    let itemHtml = '<span class="title">' + this.propsData[itemKey]['PROP_NAME'] + ':</span>';
    
    itemHtml += '<select name="' + this.propsData[itemKey]['PROP_ID'] + '">';
    itemHtml += '<option value="0">Выберите тип</option>';

    let curItemType = this.propsData[itemKey]['PROP_TYPE'];

    let arCanUse = this.propsCanUseFields[curItemType];

    arCanUse.forEach((canUseType) => {
        itemHtml += '<option value="' + canUseType + '"';

        // Отмечает сохраненные options
        if(this.ibPropsCurVals !== null && itemKey in this.ibPropsCurVals){
            let savedVal = this.ibPropsCurVals[itemKey]['FLTFIELD_TYPE'];
            if(savedVal == canUseType) itemHtml += ' selected="selected" ';
        }
        else{
            // Отмечает выбранные options
            let sessVal = sessionStorage.getItem(itemKey);
            if(sessVal == canUseType) itemHtml += ' selected="selected" ';
        }

        let curOptData = this.fieldTypes[canUseType];
        itemHtml += '>' + curOptData.NAME + '</option>';

    });

    itemHtml += '</select>';
    itemWrap.innerHTML = itemHtml;

    return itemWrap;
}

PropsFieldsTypesEditor.prototype.prmsFrmSubmit = function(){
    let propsFieldsForm = document.querySelector('#ibp_fields_form');
    let errBlockEl = document.querySelector('#err_list');

    let frmData = new FormData(propsFieldsForm);

    let curParamsData = {};

    for (const [key, value] of frmData) {

        if(value == 0){
            errBlockEl.innerHTML = `Все поля должны быть заполены. Не заполнено поле <b>${this.propsData[key]['PROP_NAME']}</b>`;
            break;
        }

        curParamsData[key] = {
            "PROP_NAME": this.propsData[key]['PROP_NAME'],
            "PROP_ID": this.propsData[key]['PROP_ID'],
            "PROP_TYPE": this.propsData[key]['PROP_TYPE'],
            "FLTFIELD_TYPE": value,
        };

        if(this.propsData[key]['PROP_TYPE'] === 'E' || this.propsData[key]['PROP_TYPE'] === 'G'){
            curParamsData[key].LNKD_IBLOCK_ID = this.propsData[key]['LNKD_IBLOCK_ID'];
        }

        if(value === 'ISR'){
            curParamsData[key].RNG_PARTS = 5;
        }

    }

    let strData = JSON.stringify(curParamsData);

    this.arParams.oInput.value = strData;

    return false;
}