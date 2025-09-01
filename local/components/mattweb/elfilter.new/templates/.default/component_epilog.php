<?php
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true) die();

use Bitrix\Main\Context;
$request = Context::getCurrent()->getRequest();
$queryParams = $request->getQueryList();
$postParams = $request->getPostList();

if($request->isPost() && (!empty($postParams["filter_send"]))){
    $arParamProperties = $arParams['ARR_PROPERTIES'];

    foreach($arParamProperties as $key => $arCurProp){
        if($arCurProp['FLTFIELD_TYPE'] == 'ISL'){
            $pstKey = 'PROPERTY_'.$key;

            if(!empty($postParams[$pstKey]) && strpos($postParams[$pstKey], '-') !== false){
                $arValsISL = explode('-', $postParams[$pstKey]);
                $minValISL = $arValsISL[0];
                $maxValISL = $arValsISL[1];

                ?>
                <script>
                     document.addEventListener('DOMContentLoaded', function(){
                         const filterMinId = document.getElementById('filter_min_<?=$key?>');
                         const filterMaxId = document.getElementById('filter_max_<?=$key?>');
                         const filterMinMax = document.getElementById('filter_<?=$key?>');

                         let minMaxVal = '<?=$minValISL?>-<?=$maxValISL?>';

                         filterMinId.value = <?=$minValISL?>;
                         filterMaxId.value = <?=$maxValISL?>;
                         filterMinMax.value = minMaxVal;

                         <?
                          $sk = (int)$key + 1;
                          $slider = 'window.slider'.$sk.'.noUiSlider';
                         ?>

                        <?=$slider?>.set([<?=$minValISL?>, <?=$maxValISL?>]);

                     });
                </script>
                <?

            }
        }
    }
}

