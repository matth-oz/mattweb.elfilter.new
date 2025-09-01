<?php
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true) die();

use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Loader;
/** @var array $arCurrentValues */

if (!Loader::includeModule('iblock'))
{
	return;
}

$iblockExists = (!empty($arCurrentValues['IBLOCK_ID']) && (int)$arCurrentValues['IBLOCK_ID'] > 0);

$arTypesEx = CIBlockParameters::GetIBlockTypes();

$arIBlocks = [];
$iblockFilter = [
	'ACTIVE' => 'Y',
];

if (!empty($arCurrentValues['IBLOCK_TYPE']))
{
	$iblockFilter['TYPE'] = $arCurrentValues['IBLOCK_TYPE'];
}

$db_iblock = CIBlock::GetList(["SORT"=>"ASC"], $iblockFilter);
while($arRes = $db_iblock->Fetch())
{
	$arIBlocks[$arRes["ID"]] = "[" . $arRes["ID"] . "] " . $arRes["NAME"];
}

// FLTFIELD_TYPE - тип поля в форме-фильтре (IT - text; IS - select; ISM - select multiply; ISL - slider; ISR - ranges; ICH - checkbox; IR - radiobutton;)
$arFieldTypes = [
	'IT' => ['FIELD'=>'input', 'TYPE'=>'text', 'NAME'=>Loc::GetMessage('INPUT_TEXT_TITLE')], 
	'IS' => ['FIELD'=>'select', 'TYPE'=>'-', 'NAME'=>Loc::GetMessage('INPUT_SELECT_TITLE')], 
	'ISM' => ['FIELD'=>'select', 'TYPE'=>'multiply', 'NAME'=>Loc::GetMessage('INPUT_SELECT_MULTI_TITLE')], 
	'ISL' => ['FIELD'=>'slider', 'TYPE'=>'-', 'NAME'=>Loc::GetMessage('INPUT_SLIDER_TITLE')], 
	'ISR' => ['FIELD'=>'ranges', 'TYPE'=>'-', 'NAME'=>Loc::GetMessage('INPUT_SELECT_RANGES_TITLE')], 
	'ICH' => ['FIELD'=>'input', 'TYPE'=>'checkbox', 'NAME'=>Loc::GetMessage('INPUT_CHECKBOXES_TITLE')], 
	'IR' => ['FIELD'=>'input', 'TYPE'=>'radio', 'NAME'=>Loc::GetMessage('INPUT_RADIOS_TITLE')], 
];

// PROP_TYPE - тип свойства (S - строка, N - число, F - файл, L - список, E - привязка к элементам, G - привязка к группам)
$arPropTypes = [
	'E' => ['IS', 'ISM'],
	'F' => ['IS', 'ISM', 'IT'],
	'G' => ['IS', 'ISM'],
	'L' => ['IR', 'ICH', 'IS', 'ISM'],
	'N' => ['ISR', 'ISL', 'IT'],
	'S' => ['IS', 'ISM', 'IT']
];

$arJsOptionsData = [];
$arPropsList = $arProps = [];

if($iblockExists){
	$obFields = CIBlockProperty::GetList(
		['sort' => 'asc'],
		['IBLOCK_ID' => $arCurrentValues['IBLOCK_ID'], 'ACTIVE' => 'Y'],
	);

	while($arField = $obFields->GetNext()){
		$arPropsList[$arField['CODE']] = $arField['NAME'];
	}
}

$arChosenProps = $arCurrentValues['IBLOCK_PROPS_LIST'];

if(!empty($arChosenProps)){
	$obFields = CIBlockProperty::GetList(
		['sort' => 'asc'],
		['IBLOCK_ID' => $arCurrentValues['IBLOCK_ID'], 'ACTIVE' => 'Y'],
	);

	while($arField = $obFields->GetNext()){

		if(!in_array($arField['CODE'], $arChosenProps)) continue;
		
		$arProps[$arField['CODE']] = [
			'PROP_NAME' => $arField['NAME'],
			'PROP_ID' => $arField['CODE'],
			'PROP_TYPE' => $arField['PROPERTY_TYPE'],
		];

		if($arField['PROPERTY_TYPE'] == 'E' || $arField['PROPERTY_TYPE'] == 'G'){
			$arProps[$arField['CODE']]['LNKD_IBLOCK_ID'] = $arField['LINK_IBLOCK_ID'];
		}
	}

	$arJsOptionsData = [
		'propsCanUseFields' => $arPropTypes,
		'fieldTypes' => $arFieldTypes,
		'propsData' => $arProps,
	];
}

$jsOptions = (!empty($arChosenProps)) ? implode('||', $arChosenProps) : '';

$arComponentParameters = [
    "GROUPS" => [],
    "PARAMETERS" => [
        "IBLOCK_TYPE" => [
			"PARENT" => "BASE",
			"NAME" => Loc::GetMessage("IBLOCK_TYPE_PARAM_TITLE"),
			"TYPE" => "LIST",
			"VALUES" => $arTypesEx,
			"DEFAULT" => "news",
			"REFRESH" => "Y",
		],
        "IBLOCK_ID" => [
			"PARENT" => "BASE",
			"NAME" => Loc::GetMessage("IBLOCK_ID_PARAM_TITLE"),
			"TYPE" => "LIST",
			"VALUES" => $arIBlocks,
			"DEFAULT" => '',
			"REFRESH" => "Y",
		],

		"IBLOCK_PROPS_LIST" =>array(
			"PARENT" => "BASE",
			"NAME" => GetMessage("IBLOCK_PROPS_LIST_TITLE"),
			"TYPE" => "LIST",
			"VALUES" => $arPropsList,
			"MULTIPLE" => "Y",
            "REFRESH" => "Y",
			"HIDDEN" => (!$iblockExists ? 'Y' : 'N'),
		),
       	"ARR_PROPERTIES" => [
			"PARENT" => "BASE",
			"NAME" => Loc::GetMessage("ARR_PROPERTIES_PARAM_TITLE"),
			"TYPE" => "CUSTOM",

			"JS_FILE" => '/local/components/mattweb/elfilter.new/settings/settings.js?a='.time(),
			"JS_EVENT" => 'OnFilterPropsTypesEdit',
			"JS_DATA" => $jsOptions,
			"DEFAULT" => json_encode($arJsOptionsData),
			"CUR_VALUES" => $arCurrentValues["ARR_PROPERTIES"],
			"REFRESH" => "Y",
			"HIDDEN" => (empty($arCurrentValues["IBLOCK_PROPS_LIST"]) ? 'Y' : 'N'), 			
		],
        "ACTION_URL" => [
			"PARENT" => "BASE",
			"NAME" => Loc::GetMessage("ACTION_URL_PARAM_TITLE"),
			"TYPE" => "STRING",
			"DEFAULT" => "",
		],
        "USE_SECTION_FILTER" => [
            "PARENT" => "BASE",
			"NAME" => Loc::GetMessage("USE_SECTION_FILTER_PARAM_TITLE"),
			"TYPE" => "CHECKBOX",
			"DEFAULT" => "N",
        ], 
		"USE_DEBUG_MODE" => [
            "PARENT" => "BASE",
			"NAME" => Loc::GetMessage("USE_DEBUG_MODE_PARAM_TITLE"),
			"TYPE" => "CHECKBOX",
			"DEFAULT" => "N",			
        ],
    ],
];