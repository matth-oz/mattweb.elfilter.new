<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();
use Bitrix\Main\Localization\Loc;

$arComponentDescription = [
    'NAME' => Loc::GetMessage('ELFILTER_COMP_NAME_VALUE'),
    'DESCRIPTION' => Loc::GetMessage('ELFILTER_COMP_DESCRIPTION_VALUE'),
    "ICON" => "/images/news_line.gif",
	"SORT" => 10,
    'PATH' => [
        'ID' => 'mattweb',
        'NAME' => Loc::GetMessage('ELFILTER_COMP_PATH_NAME_VALUE'),
    ],
];
