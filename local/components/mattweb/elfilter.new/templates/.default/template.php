<?php
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true) die();

use Bitrix\Main\Localization\Loc;

/**
 * https://www.npmjs.com/package/nouislider
 * https://refreshless.com/nouislider/
 */
$this->addExternalJS($templateFolder.'/js/nouislider.min.js');
$this->addExternalCss($templateFolder.'/js/nouislider.min.css');

require('functions.php');
?>

<?
if($arResult['USE_DEBUG_MODE'] == 'Y'){
    echo '<pre>';
    var_export($arParams);
    var_export($arResult);
    echo '</pre>';
}
?>

<?if(!empty($arResult["ERRORS"])):?>
	<?foreach($arResult["ERRORS"] as $err_mess):?>
		<?ShowError($err_mess);?><br />
	<?endforeach;?>
<?endif;?>

<?if(isset($arResult["USE_SLIDER"]) && !empty($arResult["SLIDER"])):?>
	<?if(isset($_GET["use_filter"])):?>
		<?$curFilterParams = $USER->GetParam('curFilterParams');?>
	<?endif;?>
    <script>
        document.addEventListener('DOMContentLoaded', function(){


        <?foreach($arResult["SLIDER"] as $key => $arSlSett):?>
            window.slider<?=$key + 1?> = document.getElementById('<?=$arSlSett["SLDIVID"]?>');
            const SlinpMinId<?=$key + 1?> = document.getElementById('<?=$arSlSett["SLINPMINID"]?>');
            const SlinpMaxId<?=$key + 1?> = document.getElementById('<?=$arSlSett["SLINPMAXID"]?>');
            const SlinpVal<?=$key + 1?> = document.getElementById('<?=$arSlSett["SLINPVAL"]?>');

            let rval<?=$key + 1?> = <?=$arSlSett["STSELRNGVAL"]?> + '-' + <?=$arSlSett["FINSELRNGVAL"]?>;
            SlinpMinId<?=$key + 1?>.value = <?=$arSlSett["STSELRNGVAL"]?>;
            SlinpMaxId<?=$key + 1?>.value = <?=$arSlSett["FINSELRNGVAL"]?>;

            noUiSlider.create(window.slider<?=$key + 1?>,{
                range: {
                    'min': <?=$arSlSett["STSELRNGVAL"]?>,
                    'max': <?=$arSlSett["FINSELRNGVAL"]?>
                }
                ,step: <?=$arSlSett["STEP"]?>
                <?if(isset($curFilterParams[$arSlSett["SLINPMINID"]]) && isset($curFilterParams[$arSlSett["SLINPMAXID"]])):?>
                ,start: [<?=$curFilterParams[$arSlSett["SLINPMINID"]]?>,<?=$curFilterParams[$arSlSett["SLINPMAXID"]]?>]
                <?else:?>
                ,start: [<?=$arSlSett["STSELRNGVAL"]?>,<?=$arSlSett["FINSELRNGVAL"]?>]
                <?endif;?>
                ,connect: true
            });

            window.slider<?=$key + 1?>.noUiSlider.on('slide', function(values, handle, unencoded, tap, positions, noUiSlider){
                rval<?=$key + 1?> = unencoded[0] + '-' + unencoded[1];

                SlinpMinId<?=$key + 1?>.value = unencoded[0];
                SlinpMaxId<?=$key + 1?>.value = unencoded[1];
                SlinpVal<?=$key + 1?>.value = rval<?=$key + 1?>;
            });
            
            SlinpVal<?=$key + 1?>.value = rval<?=$key + 1?>;
        <?endforeach?>
       


        });
    </script>

<?endif?>

<?$slider = $arResult["FIELDS"][2];?>
<div class="form-wrap">
	<form action="<?=$arResult["ACTION_URL"]?>" method="POST" class="elfilter-form j-elfilter-form" id="elfilter_form">
		<?foreach($arResult["FIELDS"] as $arField):?>
			<div>
				<p class="flabel"><?=$arField["FLDNAME"]?></p>
				<?=$arField["FLD_HTML"]?>
			</div>
		<?endforeach;?>
		<div class="butts">
			<input type="submit" name="filter_send" class="filter-send j-filter-send" value="<?=Loc::GetMessage('ELFILTER_TMPL_FILTER_BTN_TITLE')?>" />
			<input type="submit" name="filter_reset" class="filter-reset j-filter-reset" value="<?=Loc::GetMessage('ELFILTER_TMPL_RESET_BTN_TITLE')?>" />
		</div>
    </form>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function(){
        const filterForm = document.querySelector('.j-elfilter-form');
        const filterReset = document.querySelector('.j-filter-reset');

        filterReset.addEventListener('click', (e) => {
            let formAction = filterForm.getAttribute('action');
            formAction = formAction.replace('?use_filter=y','');
            filterForm.setAttribute('action', formAction);
        });
    });
</script>

