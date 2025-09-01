<?php

if(!function_exists('dump')){
    function dump($var, $die = false){

        echo '<pre>';
        var_export($var);
        echo '</pre>';

        if ($die) die();
    }
}
