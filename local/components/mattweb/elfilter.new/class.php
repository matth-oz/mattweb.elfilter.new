<?php
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true) die();

/**
 * https://hmarketing.ru/blog/bitrix/sozdanie-prostogo-komponenta-v-d7/
 * 
 * https://www.npmjs.com/package/nouislider
 * https://refreshless.com/nouislider/ 
 **/

use Bitrix\Main\Application,
    Bitrix\Main\Context,
    Bitrix\Main\Request,
    Bitrix\Main\SystemException,
    Bitrix\Main\Localization\Loc,
    Bitrix\Main\Loader;

Loc::loadMessages(__FILE__);

class ElfiterNew extends CBitrixComponent{
    public function onPrepareComponentParams($arParams)
    {
       $request = Context::getCurrent()->getRequest();
        
       $arParams["IBLOCK_ID"] = intVal($arParams["IBLOCK_ID"]);

       $arParams['USE_DEBUG_MODE'] = $arParams['USE_DEBUG_MODE'] == 'Y';

       if(empty($arParams["ACTION_URL"])){
           $arParams["ACTION_URL"] = $request->getRequestUri()."?use_filter=y";
       }
       else{
           $arParams["ACTION_URL"] = trim($arParams["ACTION_URL"])."?use_filter=y";
       }

       /*для комплексного компонента учитываем номер секции*/
       $arParams['SECTION_ID'] = intVal($arParams['SECTION_ID']);

       if(!empty($arParams["ARR_PROPERTIES"])){
           $arParams["ARR_PROPERTIES"] = json_decode($arParams["ARR_PROPERTIES"], true);
       }
       else{
           $arParams["ARR_PROPERTIES"] = [];
       }

       return $arParams;
    }
    
    
    public function executeComponent()
    {
        try {
            // подключаем метод проверки подключения модуля «Информационные блоки»
            $this->checkModules(['iblock']);

            global $USER;

            $ccSectionID = ($this->arParams['SECTION_ID'] != 0) ? $this->arParams['SECTION_ID'] : '';

            $this->arResult["FIELDS"] = [];

            $request = Context::getCurrent()->getRequest();

            $queryParams = $request->getQueryList();

            $postParams = $request->getPostList();
            
            // если параметры для фильтра получены или получен параметр для очистки фильтра
            // удаляем старые данные
            if($request->isPost() && (!empty($postParams["filter_send"])) || !empty($postParams["filter_reset"])){
                $USER->SetParam('elfilter', '');
                $USER->SetParam('curFilterParams', '');
            }

            $this->arResult['USE_DEBUG_MODE'] = $this->arParams['USE_DEBUG_MODE'] ? 'Y' : 'N';


            // если получены только параметры для фильтра
            // сохраняем новые параметры
            if($request->isPost() && !empty($postParams["filter_send"])){
                $arrElementsFilter = [];
                foreach($postParams as $key => $val){
                    if($key == "SECTIONS" && !in_array("-", $postParams["SECTIONS"])){
                        // фильтр по секциям (массив)
                        $arrElementsFilter["SECTION_ID"] = $postParams["SECTIONS"];
                    }
                    else if((strpos($key, "PROPERTY_") !== false && !is_array($val) && $val != "-" && $val != "") || 
                        (strpos($key, "PROPERTY_") !== false && is_array($val) && !in_array("-", $val))){
                        // фильтр по свойствам
			            $filterPropName = substr_replace($key, '', 0, strlen("PROPERTY_"));

                        if(array_key_exists($filterPropName, $this->arParams["ARR_PROPERTIES"])){
                            // получаем тип поля фильтра
				            $filterFieldType = $this->arParams["ARR_PROPERTIES"][$filterPropName]["FLTFIELD_TYPE"];

                            switch ($filterFieldType){
                                case "IT":
                                    $arrElementsFilter[$key] = "%".$val."%";
                                break;
                                case "IS":
                                    $arrElementsFilter[$key] = $val;
                                break;
                                case "ISM":
                                    if(is_array($val) && !empty($val)){
                                        $arrElementsFilter[] = [
                                            "LOGIC" => "OR",
                                            [$key => $val]
                                        ];
                                    }
                                break;
                                case "ISL":
                                    $rngpattern = "/^[0-9]+\-[0-9]+$/";
                                    if(preg_match($rngpattern, $val)){
                                        $arrVals = explode("-",$val);
                                        $arrElementsFilter["><".$key] = $arrVals;
                                    }
                                break;
                                case "ISR":
                                    $rngpattern = "/^[0-9]+\-[0-9]+$/";
                                    if(preg_match($rngpattern, $val)){
                                        $arrVals = explode("-",$val);
                                        $arrElementsFilter["><$key"] = $arrVals;
                                    }
                                break;
                                case "ICH":
                                    if(is_array($val) && !empty($val)){
                                        $arrElementsFilter[] = [
                                            "LOGIC" => "OR",
                                            [$key => $val]
                                        ];
                                    }
                                break;
                                case "IR":
                                    $arrElementsFilter[$key] = $val;
                                break;
                            }
                        }
                    }
                }

                // массив для передачи в компонент новостей
                $USER->SetParam('elfilter', $arrElementsFilter);
                // массив текущих значений фильтра для отображения в форме
                $USER->SetParam('curFilterParams', $postParams);
            }

            if(isset($queryParams["use_filter"]) && $queryParams["use_filter"] == "y"){
               
                $session = Application::getInstance()->getSession();

                if(isset($queryParams["PAGEN_1"])){
                    $arrFilterCurParams = $session['curFilterParams'];
                }
                else{
                    $arrFP = [];
                    $arrFilterCurParams = $USER->GetParam('curFilterParams');

                    foreach($arrFilterCurParams as $key=>$val){
                        $arrFP[$key] = $val;
                    }

                    $session->set('curFilterParams', $arrFP);

                }
            }

            $isFilterCP = (int)$arrFilterCurParams;

            // URL для отправки формы
            $this->arResult["ACTION_URL"] = $this->arParams["ACTION_URL"];

            $filterSections = false;
            if(isset($this->arParams["USE_SECTION_FILTER"]) && $this->arParams["USE_SECTION_FILTER"] == "Y"){
                $arSectFilter = [
                    "IBLOCK_ID" => $this->arParams["IBLOCK_ID"],
                    "GLOBAL_ACTIVE" => "Y"
                ];

                // Если у инфоблока есть секции
                if(CIBlockSection::GetCount($arSectFilter) > 0){
                    $arrSections = [];
                    $dbSectList = CIBlockSection::GetList(["SORT" => "ASC"], $arSectFilter, false, ["ID", "NAME"]);
                    
                    // получаем список секций инфоблока (массив "ИД_РАЗДЕЛА" => "Название раздела")
                    while($tmpSectArr = $dbSectList->Fetch()){
                        $arrSections[$tmpSectArr["ID"]] = $tmpSectArr["NAME"];
                    }
                    
                    if(!empty($arrSections)){
                        // Формируем HTML на основе данных и добавляем его в $arResult["FIELDS"]
                        $fld_html = '<select name="SECTIONS[]" multiple = "multiple" size="5">';
                        $fld_html .= '<option value="-">-</option>';

                        foreach($arrSections as $key => $value){
                            if($isFilterCP > 0 && is_array($arrFilterCurParams['SECTIONS']) && in_array($key, $arrFilterCurParams["SECTIONS"]))
                            {
                                $fld_html .= '<option value="'.$key.'" selected="selected">'.$value.'</option>';
                            }
                            else{
                                $fld_html .= '<option value="'.$key.'">'.$value.'</option>';
                            }
                        }
                        $fld_html .= '</select>';
                        
                        $this->arResult["FIELDS"][] = [
                            "FLDNAME" => "Разделы",
                            "FIELDTYPE" => "ISM",
                            "VALUE" => $arrSections,
                            "FLD_HTML" => $fld_html
                        ];

                        $filterSections = true;
                    }
                }
            }

            if(!empty($this->arParams["ARR_PROPERTIES"])){
                foreach($this->arParams["ARR_PROPERTIES"] as $arProp){
                    if($arProp["PROP_TYPE"] == "E" && !empty($arProp["LNKD_IBLOCK_ID"]))
                    {
                        // привязка к элементам
                        //get unique property values
                        $arpropvals =[];
                        
                        $propcd = "PROPERTY_".strtoupper($arProp["PROP_ID"]);
                        $arSelect = ["ID", $propcd];
                        
                        $arFilter = [
                            "IBLOCK_ID" => $this->arParams["IBLOCK_ID"],
                            "INCLUDE_SUBSECTION" => "Y"
                        ];
                    
                        if(!empty($ccSectionID)) $arFilter["SECTION_ID"] = $ccSectionID;
                        
                        $res = CIBlockElement::GetList([], $arFilter, false, false, $arSelect);
                        while($ob = $res->GetNextElement()){
                            $arFlds = $ob->GetFields();
                            if(!in_array($arFlds[$propcd."_VALUE"], $arpropvals)){
                                $arpropvals[] = $arFlds[$propcd."_VALUE"];
                            }
                        }
                    
                        $arSelect = ["ID","NAME"];
                        // Add unique property values into the filter
                        $arFilter = [
                            "IBLOCK_ID" => $arProp["LNKD_IBLOCK_ID"],
                            "INCLUDE_SUBSECTION" => "Y",
                            "ID" => $arpropvals,
                        ];
                        
                        $res = CIBlockElement::GetList([], $arFilter, false, false, $arSelect);
                        $lellst = [];
                        while($ob = $res->GetNextElement())
                        {
                        $arFields = $ob->GetFields();
                        $lellst[$arFields["ID"]] = $arFields["NAME"];
                        }
                        
                        if(!empty($lellst))
                        {
                            asort($lellst);

                            $fld_html = '<select name="PROPERTY_'.$arProp["PROP_ID"];
                            if($arProp["FLTFIELD_TYPE"] == "ISM") $fld_html .= '[]" multiple = "multiple" size="5">';
                            if($arProp["FLTFIELD_TYPE"] == "IS"){
                                $fld_html .= '">';
                            } 
                            $fld_html .= '<option value="-">-</option>';
                            foreach($lellst as $key => $value){


                                if($isFilterCP > 0 && is_array($arrFilterCurParams["PROPERTY_".$arProp["PROP_ID"]]) && in_array($key, $arrFilterCurParams["PROPERTY_".$arProp["PROP_ID"]]))
                                {
                                    $fld_html .= '<option value="'.$key.'" selected="selected">'.$value.'</option>';
                                }
                                else
                                {
                                    $fld_html .= '<option value="'.$key.'">'.$value.'</option>';
                                }
                                
                            }
                            $fld_html .= '</select>';
                                            
                            $this->arResult["FIELDS"][] = [
                                "FLDNAME" => $arProp["PROP_NAME"],
                                "PROPTYPE" => $arProp["PROP_TYPE"],
                                "FIELDTYPE" => $arProp["FLTFIELD_TYPE"],
                                "VALUE" => $lellst,
                                "FLD_HTML" => $fld_html
                            ];
                        }
                        else
                        {
                            // "У свойства ".$arProp["PROP_ID"]." нет значений для фильтра"
                            $this->arResult["ERRORS"][] = Loc::GetMessage('EMPTY_PROP_FILTER_VALUES', ['#PROP_NAME#' => $arProp["PROP_ID"]]); 
                            
                        }
                    }
                    elseif($arProp["PROP_TYPE"] == "S")
                    {
                        //строка
                        $arpropvals = [];
                        
                        $propcd = "PROPERTY_".strtoupper($arProp["PROP_ID"]);
                        $arSelect = ["ID", $propcd];
                        
                        $arFilter = [
                            "IBLOCK_ID" => $this->arParams["IBLOCK_ID"],
                            "INCLUDE_SUBSECTION" => "Y"
                        ];
                        
                        if(!empty($ccSectionID)) $arFilter["SECTION_ID"] = $ccSectionID;
                        
                        $res = CIBlockElement::GetList([], $arFilter, false, false, $arSelect);
                        while($ob = $res->GetNextElement()){
                            $arFlds = $ob->GetFields();
                            if(!in_array($arFlds[$propcd."_VALUE"], $arpropvals)){
                                $arpropvals[$arFlds[$propcd."_VALUE_ID"]] = $arFlds[$propcd."_VALUE"];
                            }
                        }
                        if(!empty($arpropvals))
                        {
                            asort($arpropvals);
                            if($arProp["FLTFIELD_TYPE"] == "IS" || $arProp["FLTFIELD_TYPE"] == "ISM"){
                                //select
                                $fld_html = '<select name="PROPERTY_'.$arProp["PROP_ID"];
                                if($arProp["FLTFIELD_TYPE"] == "ISM") $fld_html .= '[]" multiple = "multiple" size="5">';
                                if($arProp["FLTFIELD_TYPE"] == "IS") {
                                    $fld_html .= '">';
                                }
                                $fld_html .= '<option value="-">-</option>';

                                foreach($arpropvals as $key => $value){
                                    if(empty($key) || empty($value)) continue;

                                    if($isFilterCP > 0 && $arrFilterCurParams["PROPERTY_".$arProp["PROP_ID"]] == $value)
                                    {
                                        $fld_html .= '<option value="'.$value.'" selected="selected">'.$value.'</option>';
                                    }
                                    else
                                    {
                                        $fld_html .= '<option value="'.$value.'">'.$value.'</option>';
                                    }
                                }
                                $fld_html .= '</select>';
                            }
                            else{
                                // input type="text"
                                $fld_html = '<input type="text" name="PROPERTY_'.$arProp["PROP_ID"].'" id="fld_'.$arProp["PROP_ID"].'"/>';
                            }
                                            
                            $this->arResult["FIELDS"][] = [
                                "FLDNAME" => $arProp["PROP_NAME"],
                                "PROPTYPE" => $arProp["PROP_TYPE"],
                                "FIELDTYPE" => $arProp["FLTFIELD_TYPE"],
                                "VALUE" => $arpropvals,
                                "FLD_HTML" => $fld_html
                            ];
                        }
                        else
                        {
                            $this->arResult["ERRORS"][] = Loc::GetMessage('EMPTY_PROP_FILTER_VALUES', ['#PROP_NAME#' => $arProp["PROP_ID"]]);
                        }
                    }
                    elseif($arProp["PROP_TYPE"] == "N"){
                        // число
                        
                        $arpropvals = [];
                        
                        $propcd = "PROPERTY_".strtoupper($arProp["PROP_ID"]);
                        $arSelect = ["ID", $propcd];
                        
                        $arFilter = [
                            "IBLOCK_ID" => $this->arParams["IBLOCK_ID"],
                            "INCLUDE_SUBSECTION" => "Y"
                        ];
                        
                        if(!empty($ccSectionID)) $arFilter["SECTION_ID"] = $ccSectionID;
                        
                        $res = CIBlockElement::GetList([], $arFilter, false, false, $arSelect);
                        while($ob = $res->GetNextElement()){
                            $arFlds = $ob->GetFields();
                            if(!in_array($arFlds[$propcd."_VALUE"], $arpropvals)){
                                $arpropvals[$arFlds[$propcd."_VALUE_ID"]] = $arFlds[$propcd."_VALUE"];
                            }
                        }
                        
                        if(!empty($arpropvals)){
                        
                            // remove repeated values from array and sort result
                            $arpropvals = array_unique($arpropvals);
                            sort($arpropvals);
                            $lastel_key = count($arpropvals)-1;
                            
                            if($arProp["FLTFIELD_TYPE"] == "ISR" && !empty($arProp["RNG_PARTS"])){
                                //select - ranges
                                $range_parts = intVal($arProp["RNG_PARTS"]);
                                
                                $minPropVal = $arpropvals[0];
                                $maxPropVal = $arpropvals[$lastel_key];
                                
                                $step = floor($maxPropVal/$range_parts);
                                
                                $fld_html = '<select name="PROPERTY_'.$arProp["PROP_ID"].'">';
                                $fld_html .= '<option value="-">-</option>';

                                for($i = $minPropVal; $i <= $maxPropVal; $i += $step){
                                    $ii = ($i == $minPropVal) ? $i : $i + 1;
                                    $a = (($i+$step) > $maxPropVal) ? $maxPropVal : $i+$step;
                                    
                                    if($i < $maxPropVal){
                                        if($isFilterCP > 0 && $arrFilterCurParams["PROPERTY_".$arProp["PROP_ID"]] == $ii."-".$a)
                                        {
                                            $fld_html .= '<option value="'.$ii.'-'.$a.'" selected="selected">'.$ii."-".$a.'</option>';
                                        }
                                        else
                                        {
                                            $fld_html .= '<option value="'.$ii.'-'.$a.'">'.$ii."-".$a.'</option>';
                                        }
                                    }
                                        
                                }
                                $fld_html .= '</select>';
                                
                            }
                            elseif($arProp["FLTFIELD_TYPE"] == "ISL"){
                                //slider noUiSlider
                                
                                $this->arResult["USE_SLIDER"] = "Y";
                                
                                $arSliderSettings = [];
                                
                                //range
                                $strangeval = $arpropvals[0];
                                $finrangeval = $arpropvals[$lastel_key];
                                
                                // step - шаг в слайдере
                                $step = floor($finrangeval / count($arpropvals));
                                
                                // selected range
                                $stselrng = floor($finrangeval/4);
                                $finselrng = floor($finrangeval - ($finrangeval/4));
                                
                                $arSliderSettings["SLDIVID"] = "slider_".$arProp["PROP_ID"];
                                $arSliderSettings["STRANGEVAL"] = $strangeval;
                                $arSliderSettings["FINRANGEVAL"] = $finrangeval;
                                $arSliderSettings["STSELRNGVAL"] = $stselrng;
                                $arSliderSettings["FINSELRNGVAL"] = $finselrng;
                                $arSliderSettings["STEP"] = $step;
                                $arSliderSettings["HANDLES"] = 2;
                                $arSliderSettings["SLINPMINID"] = "filter_min_".$arProp["PROP_ID"];
                                $arSliderSettings["SLINPMAXID"] = "filter_max_".$arProp["PROP_ID"];
                                $arSliderSettings["SLINPVAL"] = "filter_".$arProp["PROP_ID"];
                                
                                $fld_html = '<div id="slider_'.$arProp["PROP_ID"].'" class="sl-wrap"></div>';
                                $fld_html .= '<div class="mnmxvals">';
                                $fld_html .= '<input type="text" name="filter_min'.$arProp["PROP_ID"].'" id="filter_min_'.$arProp["PROP_ID"].'" />';
                                $fld_html .= '<input type="text" name="filter_max'.$arProp["PROP_ID"].'" id="filter_max_'.$arProp["PROP_ID"].'" />';
                                $fld_html .= '<input type="hidden" name="PROPERTY_'.$arProp["PROP_ID"].'" id="filter_'.$arProp["PROP_ID"].'" value="" />';
                                $fld_html .= '</div>';
                                
                                // Slider settings
                                $this->arResult["SLIDER"][] = $arSliderSettings;
                            }
                            else{
                                // input type=text
                                $fld_html = '<input type="text" name="PROPERTY_'.$arProp["PROP_ID"].'" id="fld_'.$arProp["PROP_ID"].'"/>';
                            }
                            
                            $this->arResult["FIELDS"][] = [
                                "FLDNAME" => $arProp["PROP_NAME"],
                                "PROPTYPE" => $arProp["PROP_TYPE"],
                                "FIELDTYPE" => $arProp["FLTFIELD_TYPE"],
                                "FLD_HTML" => $fld_html
                            ];
                        
                        }
                        else
                        {
                            $this->arResult["ERRORS"][] = Loc::GetMessage('EMPTY_PROP_FILTER_VALUES', ['#PROP_NAME#' => $arProp["PROP_ID"]]);                            
                        }
                        
                    }
                    elseif($arProp["PROP_TYPE"] == "L"){
                        // список

                        $arpropvals = [];
                        
                        $arFilter = ["IBLOCK_ID" => $this->arParams["IBLOCK_ID"], "CODE" => $arProp["PROP_ID"]];

                        $property_enums = CIBlockPropertyEnum::GetList([], $arFilter);
                        while($enum_fields = $property_enums -> GetNext())
                        {
                            $arpropvals[$enum_fields["ID"]] = $enum_fields["VALUE"];
                        }
                        
                        if(!empty($arpropvals) > 0)
                        {
                            asort($arpropvals);
                            $fld_html = '';
                            if($arProp["FLTFIELD_TYPE"] == "IR"){
                                $fld_html .= '<div class="ir-wrap">';

                                foreach($arpropvals as $key => $value){
                                    if($isFilterCP > 0 && array_key_exists($arrFilterCurParams["PROPERTY_".$arProp["PROP_ID"]], $arpropvals) && $arrFilterCurParams["PROPERTY_".$arProp["PROP_ID"]] == $key){
                                        $fld_html .= '<label class="ir"><input type="radio" name="PROPERTY_'.$arProp["PROP_ID"].'" value="'.$key.'" checked="checked">&nbsp;'.$value.'</label>';
                                    }
                                    else{
                                        $fld_html .= '<label class="ir"><input type="radio" name="PROPERTY_'.$arProp["PROP_ID"].'" value="'.$key.'">&nbsp;'.$value.'</label>';
                                    }
                                    
                                }
                                $fld_html .= '</div>';
                            }
                            elseif($arProp["FLTFIELD_TYPE"] == "ICH"){
                                $fld_html .= '<div class="ir-wrap">';
                                foreach($arpropvals as $key => $value){
                                    if($isFilterCP > 0 && is_array($arrFilterCurParams["PROPERTY_".$arProp["PROP_ID"]]) && in_array($key, $arrFilterCurParams["PROPERTY_".$arProp["PROP_ID"]])){
                                        $fld_html .= '<label class="ir"><input type="checkbox" name="PROPERTY_'.$arProp["PROP_ID"].'[]" value="'.$key.'" checked="checked">&nbsp;'.$value.'</label>';
                                    }
                                    else{
                                        $fld_html .= '<label class="ir"><input type="checkbox" name="PROPERTY_'.$arProp["PROP_ID"].'[]" value="'.$key.'">&nbsp;'.$value.'</label>';
                                    }
                                }
                                $fld_html .= '</div>';
                            }
                            elseif($arProp["FLTFIELD_TYPE"] == "IS" || $arProp["FLTFIELD_TYPE"] == "ISM"){
                                $fld_html = '<select name="PROPERTY_'.$arProp["PROP_ID"];
                                
                                if($arProp["FLTFIELD_TYPE"] == "ISM") $fld_html .= '[]" multiple = "multiple" size="5">';
                                if($arProp["FLTFIELD_TYPE"] == "IS") {
                                    $fld_html .= '">';
                                }
                                    $fld_html .= '<option value="-">-</option>';
                                    
                                    foreach($arpropvals as $key => $value){
                                        if($isFilterCP > 0 && $arrFilterCurParams["PROPERTY_".$arProp["PROP_ID"]] == $key)
                                        {
                                            $fld_html .= '<option value="'.$key.'" selected="selected">'.$value.'</option>';
                                        }
                                        else
                                        {
                                            $fld_html .= '<option value="'.$key.'">'.$value.'</option>';
                                        }
                                    }
                                $fld_html .= '</select>';
                            }
                        }
                        else
                        {
                            $this->arResult["ERRORS"][] = Loc::GetMessage('EMPTY_PROP_FILTER_VALUES', ['#PROP_NAME#' => $arProp["PROP_ID"]]);
                        }
                        
                        $this->arResult["FIELDS"][] = [
                            "FLDNAME" => $arProp["PROP_NAME"],
                            "PROPTYPE" => $arProp["PROP_TYPE"],
                            "FIELDTYPE" => $arProp["FLTFIELD_TYPE"],
                            "VALUE" => $arpropvals,
                            "FLD_HTML" => $fld_html
                        ];
                    }
                    elseif($arProp["PROP_TYPE"] == "G"){
                        
                        // привязка к группам
                        $arpropvals = [];
                        
                        $propcd = "PROPERTY_".strtoupper($arProp["PROP_ID"]);
                        $arSelect = ["ID", $propcd];
                        
                        $arFilter = [
                            "IBLOCK_ID" => $this->arParams["IBLOCK_ID"],
                            "INCLUDE_SUBSECTION" => "Y"
                        ];
                        
                        if(!empty($ccSectionID)) $arFilter["SECTION_ID"] = $ccSectionID;
                        
                        $res = CIBlockElement::GetList([], $arFilter, false, false, $arSelect);
                        while($ob = $res->GetNextElement()){
                            $arFlds = $ob->GetFields();
                            if(!in_array($arFlds[$propcd."_VALUE"], $arpropvals)){
                                $arpropvals[] = $arFlds[$propcd."_VALUE"];
                            }
                        }
                        
                        if(!empty($arpropvals)){
                            asort($arpropvals);
                            $arFilter = ["ID" => $arpropvals, "IBLOCK_ID" => $arProp["LNKD_IBLOCK_ID"]];
                            $res = CIBlockSection::GetList([], $arFilter, false, ["ID","NAME"]);
                            $fld_html = '<select name="PROPERTY_'.$arProp["PROP_ID"];
                                if($arProp["FLTFIELD_TYPE"] == "ISM") $fld_html .= '[]" multiple = "multiple" size="5">';
                                if($arProp["FLTFIELD_TYPE"] == "IS") {
                                    $fld_html .= '">';
                                }
                                $fld_html .= '<option value="-">-</option>';

                                while($sinf = $res->GetNext()){

                                    if($isFilterCP > 0 && is_array($arrFilterCurParams["PROPERTY_".$arProp["PROP_ID"]]) && in_array($sinf["ID"], $arrFilterCurParams["PROPERTY_".$arProp["PROP_ID"]]))                                   
                                    {
                                        $fld_html .= '<option value="'.$sinf["ID"].'" selected="selected">'.$sinf["NAME"].'</option>';
                                    }
                                    else
                                    {
                                        $fld_html .= '<option value="'.$sinf["ID"].'">'.$sinf["NAME"].'</option>';
                                    }
                                                        
                                }
                            $fld_html .= '</select>';
                            
                            $this->arResult["FIELDS"][] = [
                                "FLDNAME" => $arProp["PROP_NAME"],
                                "PROPTYPE" => $arProp["PROP_TYPE"],
                                "FIELDTYPE" => $arProp["FLTFIELD_TYPE"],
                                "VALUE" => $arpropvals,
                                "FLD_HTML" => $fld_html
                            ];
                        }
                        else
                        {
                            $this->arResult["ERRORS"][] = Loc::GetMessage('EMPTY_PROP_FILTER_VALUES', ['#PROP_NAME#' => $arProp["PROP_ID"]]);
                        }
                    }
                } // foreach($this->arParams["ARR_PROPERTIES"] as $arProp)



            }else{
                if(!$filterSections) $this->arResult["ERRORS"][] = Loc::GetMessage('EMPTY_FILTER_FIELDS_LIST');
            }

            $this->IncludeComponentTemplate();

        } catch (SystemException $e) {
            ShowError($e->getMessage());
        }
    }

    protected function checkModules(array $arModules):void
    {
        foreach($arModules as $module){
            // если модуль не подключен
            if (!Loader::includeModule($module))
                // выводим сообщение в catch
                throw new SystemException(Loc::getMessage('INC_MODULE_NOT_INSTALLED', ['#MODULE_NAME#'=>$module]));
        }
    }

}
