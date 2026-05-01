<?php
/**
 * Created by PhpStorm.
 * User: Alex
 * Date: 17.06.2019
 * Time: 20:34
 */

CModule::IncludeModule("aspro.next");

function loadIncludes()
{
    $dir = $_SERVER["DOCUMENT_ROOT"] . "/local/php_interface/include_function/";

    if (!is_dir($dir)) {
        return;
    }

    $includeFiles = scandir($dir);

    foreach ($includeFiles as $include) {
        if ($include === "." || $include === "..") {
            continue;
        }

        $filePath = $dir . $include;

        if (is_file($filePath)) {
            require_once $filePath;
        }
    }
}

loadIncludes();


// function isPrivacyPolicyPageCustom()
// {
//     $uri = $_SERVER["REQUEST_URI"] ?? "";
//     return strpos($uri, "/debug-header.php") !== false;
// }


AddEventHandler("main", "OnProlog", "customPrivacyHeaderAssets");

function customPrivacyHeaderAssets()
{
    global $APPLICATION;

    if (!is_object($APPLICATION)) {
        return;
    }

    // Шрифты
    $APPLICATION->AddHeadString('<link rel="preconnect" href="https://fonts.googleapis.com">');
    $APPLICATION->AddHeadString('<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>');
    $APPLICATION->AddHeadString('<link href="https://fonts.googleapis.com/css2?family=PT+Sans:ital,wght@0,400;0,700;1,400;1,700&family=Sofia+Sans+Condensed:ital,wght@0,1..1000;1,1..1000&display=swap" rel="stylesheet">');

    // Общие стили для всех страниц
    $APPLICATION->SetAdditionalCSS("/local/css/header.css");
   
    $APPLICATION->AddHeadScript("/local/js/script.js");

    // Swiper и Fancybox для всех страниц каталога
    $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (strpos($uri, '/catalog/') === 0) {
        $APPLICATION->SetAdditionalCSS("https://cdn.jsdelivr.net/npm/@fancyapps/ui@5/dist/fancybox/fancybox.css");
        $APPLICATION->SetAdditionalCSS("https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css");
        $APPLICATION->AddHeadScript("https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js");
        $APPLICATION->AddHeadScript("https://cdn.jsdelivr.net/npm/@fancyapps/ui@5/dist/fancybox/fancybox.umd.js");
         $APPLICATION->SetAdditionalCSS("/local/css/index.css");
    }
}



AddEventHandler("main", "OnEndBufferContent", "customReplacePrivacyHeader");

function customReplacePrivacyHeader(&$content)
{
    $uri = $_SERVER['REQUEST_URI'] ?? '';

    if (
        strpos($uri, '/ajax/') !== false ||
        strpos($uri, 'ajax_load') !== false ||
        !empty($_SERVER['HTTP_X_REQUESTED_WITH']) ||
        !empty($_GET['template'])
    ) {
        return;
    }

    $headerPath = $_SERVER["DOCUMENT_ROOT"] . "/local/pages/header.php";
    if (!is_file($headerPath)) return;

    ob_start();
    include $headerPath;
    $customHeader = ob_get_clean();
    if (trim($customHeader) === "") return;

    $customBlock = "\n<!-- CUSTOM_HEADER -->\n" . $customHeader . "\n<!-- /CUSTOM_HEADER -->\n";

    // Полностью удаляем header_wrap с содержимым
    $content = preg_replace(
        '#<div\s+class="header_wrap[^"]*"[^>]*>.*?(?=<div\s+id="headerfixed"|<div\s+id="mobileheader"|<div\s+class="wraps)#is',
        $customBlock,
        $content,
        1
    );

    // Удаляем headerfixed полностью
    $content = preg_replace(
        '#<div\s+id="headerfixed"[^>]*>.*?(?=<div\s+id="mobileheader"|<div\s+class="wraps)#is',
        '',
        $content,
        1
    );

    // Удаляем mobileheader полностью
    $content = preg_replace(
        '#<div\s+id="mobileheader"[^>]*>.*?(?=<div\s+id="mobilemenu"|<div\s+class="wraps)#is',
        '',
        $content,
        1
    );

    // mobilemenu — оставляем но скрываем (нужен для jqm попапов)
    $content = preg_replace(
        '#(<div\s+id="mobilemenu"[^>]*>)#is',
        '<div id="mobilemenu" style="display:none!important;visibility:hidden;position:absolute;pointer-events:none;height:0;overflow:hidden;">',
        $content,
        1
    );
    
}

AddEventHandler("main", "OnEndBufferContent", "customReplaceProductHero");

function customReplaceProductHero(&$content)
{
    // Вырезаем стикеры из оригинального контента
$stickersHtml = '';
if (preg_match('/<div\s+class="stickers">.*?<\/div>\s*<\/div>/is', $content, $stickersMatch)) {
    $stickersHtml = $stickersMatch[0];
}
    $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

    // Только страницы каталога
    if (strpos($uri, '/catalog/') !== 0) {
        return;
    }

    // Только страницы товаров (не разделы)
    if (strpos($content, 'item_main_info') === false) {
        return;
    }

    if (strpos($content, 'PRODUCT_HERO_INSERTED') !== false) {
        return;
    }

    // Извлекаем CODE из URL — последний сегмент перед финальным /
    $urlParts = explode('/', trim($uri, '/'));
    $code = end($urlParts);

    if (empty($code)) {
        return;
    }

    $arFilter = array(
        'IBLOCK_ID' => 17,
        'ACTIVE'    => 'Y',
        'CODE'      => $code,
    );

    $arSelect = array(
        'ID', 'NAME', 'DETAIL_TEXT', 'PREVIEW_TEXT',
        'DETAIL_PICTURE', 'PREVIEW_PICTURE',
        'DETAIL_PAGE_URL', 'IBLOCK_ID',
    );

    $rsEl = CIBlockElement::GetList(
        array(),
        $arFilter,
        false,
        array('nTopCount' => 1),
        $arSelect
    );

    $arEl = $rsEl ? $rsEl->GetNext() : null;

    if (!$arEl) {
        return;
    }

    $elId = (int)$arEl['ID'];


// Бренд — ПОСЛЕ получения $elId
$brandImg = '';
$brandUrl = '';
$rsBrand = CIBlockElement::GetProperty(17, $elId, array(), array('CODE' => 'BRAND'));
if ($arBrand = $rsBrand->Fetch()) {
    if (!empty($arBrand['VALUE'])) {
        $rsBrandEl = CIBlockElement::GetList(
            array(),
            array('IBLOCK_ID' => 14, 'ID' => $arBrand['VALUE'], 'ACTIVE' => 'Y'),
            false,
            array('nTopCount' => 1),
            array('ID', 'DETAIL_PAGE_URL', 'PREVIEW_PICTURE')
        );
        if ($arBrandEl = $rsBrandEl->GetNext()) {
            $brandUrl = $arBrandEl['DETAIL_PAGE_URL'];
            if (!empty($arBrandEl['PREVIEW_PICTURE'])) {
                $p = CFile::GetFileArray($arBrandEl['PREVIEW_PICTURE']);
                if ($p) $brandImg = $p['SRC'];
            }
        }
    }
}
    // Картинки
    $mainPic = '';
    if (!empty($arEl['DETAIL_PICTURE'])) {
        $p = CFile::GetFileArray($arEl['DETAIL_PICTURE']);
        if ($p) $mainPic = $p['SRC'];
    }
    if (!$mainPic && !empty($arEl['PREVIEW_PICTURE'])) {
        $p = CFile::GetFileArray($arEl['PREVIEW_PICTURE']);
        if ($p) $mainPic = $p['SRC'];
    }

    $arImages = array();
    if ($mainPic) $arImages[] = $mainPic;

    $rsProps = CIBlockElement::GetProperty(17, $elId, array(), array('CODE' => 'MORE_PHOTO'));
    while ($arProp = $rsProps->Fetch()) {
        if (!empty($arProp['VALUE'])) {
            $p = CFile::GetFileArray($arProp['VALUE']);
            if ($p && $p['SRC'] !== $mainPic) $arImages[] = $p['SRC'];
        }
    }

    // Цена
    $arPrice  = CPrice::GetBasePrice($elId);
    $price    = $arPrice ? (float)$arPrice['PRICE'] : 0;
    $currency = $arPrice ? $arPrice['CURRENCY'] : 'RUB';
    $priceOld = 0;

    $rsPrices = CPrice::GetList(array(), array('PRODUCT_ID' => $elId));
    while ($arP = $rsPrices->Fetch()) {
        if ($arP['CATALOG_GROUP_ID'] != 1 && $arP['PRICE'] > $price) {
            $priceOld = (float)$arP['PRICE'];
        }
    }

    $priceFormatted    = number_format($price, 0, '.', ' ');
    $priceOldFormatted = $priceOld ? number_format($priceOld, 0, '.', ' ') : '';

    // Наличие
$inStock  = true;
$stockText = 'ЕСТЬ В НАЛИЧИИ';

    // Скидка
    $discountPct = '';
    if ($priceOld > 0 && $price > 0) {
        $discountPct = '-' . round(($priceOld - $price) / $priceOld * 100) . '%';
    }

    $name     = htmlspecialchars($arEl['NAME']);
    $descText = $arEl['PREVIEW_TEXT'] ?: $arEl['DETAIL_TEXT'] ?: '';

    // Галерея
    $slidesHtml = '';
    $thumbsHtml = '';
    foreach ($arImages as $i => $imgSrc) {
        $active      = $i === 0 ? ' is-active' : '';
        $slidesHtml .= '
        <div class="swiper-slide">
            <a href="' . htmlspecialchars($imgSrc) . '" data-fancybox="product-gallery" data-caption="Фото ' . ($i + 1) . '">
                <img src="' . htmlspecialchars($imgSrc) . '" alt="' . $name . '" class="product-gallery__img">
            </a>
        </div>';
        $thumbsHtml .= '
        <button class="product-gallery__thumb' . $active . '" data-slide="' . $i . '" type="button">
            <img src="' . htmlspecialchars($imgSrc) . '" alt="">
        </button>';
    }

 // Кнопка В корзину — блокируем только если нет в наличии
$cartDisabled = !$inStock ? 'disabled style="opacity:0.5;pointer-events:none;"' : '';
$randomViewers = rand(3, 47);
$basketBlock = '
<div class=" product-hero__buy-row counter_wrapp">
    <div class="counter_block big_basket" data-offers="N" data-item="' . $elId . '">
        <span class="minus" id="bx_117848907_' . $elId . '_quant_down">
             <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
<path d="M4.16663 10H15.8333" stroke="black" stroke-opacity="0.3" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
</svg>
</span>
        <input type="text" class="text bk_quantity" id="bx_117848907_' . $elId . '_quantity" name="quantity" value="1">
        <span class="plus" id="bx_117848907_' . $elId . '_quant_up">
         <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                      <path d="M15 10.8317H10.8333V14.9983C10.8333 15.2194 10.7455 15.4313 10.5892 15.5876C10.4329 15.7439 10.221 15.8317 9.99996 15.8317C9.77895 15.8317 9.56698 15.7439 9.4107 15.5876C9.25442 15.4313 9.16663 15.2194 9.16663 14.9983V10.8317H4.99996C4.77895 10.8317 4.56698 10.7439 4.4107 10.5876C4.25442 10.4313 4.16663 10.2194 4.16663 9.99834C4.16663 9.77733 4.25442 9.56537 4.4107 9.40909C4.56698 9.25281 4.77895 9.16501 4.99996 9.16501H9.16663V4.99834C9.16663 4.77733 9.25442 4.56537 9.4107 4.40909C9.56698 4.25281 9.77895 4.16501 9.99996 4.16501C10.221 4.16501 10.4329 4.25281 10.5892 4.40909C10.7455 4.56537 10.8333 4.77733 10.8333 4.99834V9.16501H15C15.221 9.16501 15.4329 9.25281 15.5892 9.40909C15.7455 9.56537 15.8333 9.77733 15.8333 9.99834C15.8333 10.2194 15.7455 10.4313 15.5892 10.5876C15.4329 10.7439 15.221 10.8317 15 10.8317Z" fill="black"/>
                      </svg></span>
    </div>

    <div id="bx_117848907_' . $elId . '_basket_actions" class="button_block product-hero__cart-wrap">
        <!--noindex-->
        <span ' . $cartDisabled . '
            data-value="' . $price . '"
            data-currency="' . $currency . '"
            data-rid=""
            class="product-hero__cart-btn btn-lg w_icons to-cart btn btn-default transition_bg animate-load"
            data-item="' . $elId . '"
            data-float_ratio="1"
            data-ratio="1"
            data-bakset_div="bx_basket_div_' . $elId . '"
            data-props=""
            data-part_props="Y"
            data-add_props="Y"
            data-empty_props="Y"
            data-offers=""
            data-iblockid="17"
            data-quantity="1">
            <i></i><span>В КОРЗИНУ</span>
             <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path fill-rule="evenodd" clip-rule="evenodd" d="M12 4.5H13.307C13.6464 4.49996 13.9812 4.57871 14.285 4.73004C14.5888 4.88137 14.8534 5.10116 15.0578 5.37209C15.2622 5.64303 15.401 5.95773 15.4632 6.2914C15.5253 6.62508 15.5092 6.96862 15.416 7.295L14.122 11.825C13.9427 12.4518 13.5642 13.0031 13.0436 13.3955C12.5231 13.7879 11.8889 14.0001 11.237 14H4.763C4.11098 14.0001 3.47668 13.7877 2.95612 13.3951C2.43556 13.0025 2.05709 12.4509 1.878 11.824L0.584002 7.295C0.490829 6.96862 0.474685 6.62508 0.536842 6.2914C0.598998 5.95773 0.737757 5.64303 0.942196 5.37209C1.14664 5.10116 1.41117 4.88137 1.71498 4.73004C2.0188 4.57871 2.35359 4.49996 2.693 4.5H4V3C4 2.46957 4.21072 1.96086 4.58579 1.58579C4.96086 1.21071 5.46957 1 6 1H10C10.5304 1 11.0391 1.21071 11.4142 1.58579C11.7893 1.96086 12 2.46957 12 3V4.5ZM5.5 4.5V3C5.5 2.86739 5.55268 2.74021 5.64645 2.64645C5.74022 2.55268 5.86739 2.5 6 2.5H10C10.1326 2.5 10.2598 2.55268 10.3536 2.64645C10.4473 2.74021 10.5 2.86739 10.5 3V4.5H5.5ZM11.237 12.5H4.763C4.43707 12.4999 4.12004 12.3937 3.85986 12.1974C3.59968 12.0011 3.41052 11.7254 3.321 11.412L2.027 6.883C1.99761 6.77992 1.99254 6.67142 2.01218 6.56604C2.03181 6.46066 2.07563 6.36128 2.14018 6.2757C2.20472 6.19012 2.28824 6.12068 2.38417 6.07284C2.48009 6.025 2.58581 6.00007 2.693 6H13.307C13.4142 6.00007 13.5199 6.025 13.6158 6.07284C13.7118 6.12068 13.7953 6.19012 13.8598 6.2757C13.9244 6.36128 13.9682 6.46066 13.9878 6.56604C14.0075 6.67142 14.0024 6.77992 13.973 6.883L12.679 11.413C12.5893 11.7262 12.4001 12.0017 12.1399 12.1978C11.8797 12.3939 11.5628 12.5 11.237 12.5ZM6.647 11.235C6.45208 11.2739 6.2497 11.2338 6.08432 11.1235C5.91895 11.0133 5.8041 10.8419 5.765 10.647L5.265 8.147C5.23345 7.95513 5.27765 7.75851 5.38828 7.5986C5.4989 7.4387 5.66731 7.328 5.85798 7.28987C6.04864 7.25174 6.24667 7.28914 6.41029 7.3942C6.57391 7.49926 6.69033 7.66376 6.735 7.853L7.235 10.353C7.27387 10.5479 7.23377 10.7503 7.12352 10.9157C7.01327 11.0811 6.84188 11.1959 6.647 11.235ZM10.735 8.147C10.7581 8.04903 10.7613 7.9474 10.7443 7.84818C10.7273 7.74896 10.6906 7.65417 10.6362 7.56947C10.5818 7.48476 10.5109 7.41187 10.4277 7.35514C10.3446 7.29841 10.2509 7.259 10.1522 7.23926C10.0534 7.21952 9.95177 7.21985 9.85319 7.24023C9.75461 7.26062 9.66115 7.30064 9.57836 7.35791C9.49558 7.41518 9.42517 7.48853 9.37133 7.57359C9.3175 7.65865 9.28134 7.75367 9.265 7.853L8.765 10.353C8.74188 10.451 8.73871 10.5526 8.75569 10.6518C8.77267 10.751 8.80945 10.8458 8.86384 10.9305C8.91823 11.0152 8.98911 11.0881 9.07226 11.1449C9.15542 11.2016 9.24914 11.241 9.34785 11.2607C9.44656 11.2805 9.54823 11.2802 9.64681 11.2598C9.74539 11.2394 9.83886 11.1994 9.92164 11.1421C10.0044 11.0848 10.0748 11.0115 10.1287 10.9264C10.1825 10.8414 10.2187 10.7463 10.235 10.647L10.735 8.147Z" fill="white"/>
                    </svg>
        </span>
        <a rel="nofollow" href="/basket/"
            class="product-hero__cart-btn product-hero__cart-btn--in btn-lg w_icons in-cart btn btn-default transition_bg"
            data-item="' . $elId . '"
            style="display:none;">
            <i></i><span>В КОРЗИНЕ</span>
             <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path fill-rule="evenodd" clip-rule="evenodd" d="M12 4.5H13.307C13.6464 4.49996 13.9812 4.57871 14.285 4.73004C14.5888 4.88137 14.8534 5.10116 15.0578 5.37209C15.2622 5.64303 15.401 5.95773 15.4632 6.2914C15.5253 6.62508 15.5092 6.96862 15.416 7.295L14.122 11.825C13.9427 12.4518 13.5642 13.0031 13.0436 13.3955C12.5231 13.7879 11.8889 14.0001 11.237 14H4.763C4.11098 14.0001 3.47668 13.7877 2.95612 13.3951C2.43556 13.0025 2.05709 12.4509 1.878 11.824L0.584002 7.295C0.490829 6.96862 0.474685 6.62508 0.536842 6.2914C0.598998 5.95773 0.737757 5.64303 0.942196 5.37209C1.14664 5.10116 1.41117 4.88137 1.71498 4.73004C2.0188 4.57871 2.35359 4.49996 2.693 4.5H4V3C4 2.46957 4.21072 1.96086 4.58579 1.58579C4.96086 1.21071 5.46957 1 6 1H10C10.5304 1 11.0391 1.21071 11.4142 1.58579C11.7893 1.96086 12 2.46957 12 3V4.5ZM5.5 4.5V3C5.5 2.86739 5.55268 2.74021 5.64645 2.64645C5.74022 2.55268 5.86739 2.5 6 2.5H10C10.1326 2.5 10.2598 2.55268 10.3536 2.64645C10.4473 2.74021 10.5 2.86739 10.5 3V4.5H5.5ZM11.237 12.5H4.763C4.43707 12.4999 4.12004 12.3937 3.85986 12.1974C3.59968 12.0011 3.41052 11.7254 3.321 11.412L2.027 6.883C1.99761 6.77992 1.99254 6.67142 2.01218 6.56604C2.03181 6.46066 2.07563 6.36128 2.14018 6.2757C2.20472 6.19012 2.28824 6.12068 2.38417 6.07284C2.48009 6.025 2.58581 6.00007 2.693 6H13.307C13.4142 6.00007 13.5199 6.025 13.6158 6.07284C13.7118 6.12068 13.7953 6.19012 13.8598 6.2757C13.9244 6.36128 13.9682 6.46066 13.9878 6.56604C14.0075 6.67142 14.0024 6.77992 13.973 6.883L12.679 11.413C12.5893 11.7262 12.4001 12.0017 12.1399 12.1978C11.8797 12.3939 11.5628 12.5 11.237 12.5ZM6.647 11.235C6.45208 11.2739 6.2497 11.2338 6.08432 11.1235C5.91895 11.0133 5.8041 10.8419 5.765 10.647L5.265 8.147C5.23345 7.95513 5.27765 7.75851 5.38828 7.5986C5.4989 7.4387 5.66731 7.328 5.85798 7.28987C6.04864 7.25174 6.24667 7.28914 6.41029 7.3942C6.57391 7.49926 6.69033 7.66376 6.735 7.853L7.235 10.353C7.27387 10.5479 7.23377 10.7503 7.12352 10.9157C7.01327 11.0811 6.84188 11.1959 6.647 11.235ZM10.735 8.147C10.7581 8.04903 10.7613 7.9474 10.7443 7.84818C10.7273 7.74896 10.6906 7.65417 10.6362 7.56947C10.5818 7.48476 10.5109 7.41187 10.4277 7.35514C10.3446 7.29841 10.2509 7.259 10.1522 7.23926C10.0534 7.21952 9.95177 7.21985 9.85319 7.24023C9.75461 7.26062 9.66115 7.30064 9.57836 7.35791C9.49558 7.41518 9.42517 7.48853 9.37133 7.57359C9.3175 7.65865 9.28134 7.75367 9.265 7.853L8.765 10.353C8.74188 10.451 8.73871 10.5526 8.75569 10.6518C8.77267 10.751 8.80945 10.8458 8.86384 10.9305C8.91823 11.0152 8.98911 11.0881 9.07226 11.1449C9.15542 11.2016 9.24914 11.241 9.34785 11.2607C9.44656 11.2805 9.54823 11.2802 9.64681 11.2598C9.74539 11.2394 9.83886 11.1994 9.92164 11.1421C10.0044 11.0848 10.0748 11.0115 10.1287 10.9264C10.1825 10.8414 10.2187 10.7463 10.235 10.647L10.735 8.147Z" fill="white"/>
                    </svg>
        </a>
        <span class="hidden" data-js-item-name="' . $name . '"></span>
        <!--/noindex-->
    </div>
</div>
<div class="product-hero__viewers">
                  <svg width="14" height="14" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                  <path fill-rule="evenodd" clip-rule="evenodd" d="M9.33329 6.99999C9.33329 7.61883 9.08746 8.21232 8.64988 8.64991C8.21229 9.08749 7.6188 9.33332 6.99996 9.33332C6.38112 9.33332 5.78763 9.08749 5.35004 8.64991C4.91246 8.21232 4.66663 7.61883 4.66663 6.99999C4.66663 6.38115 4.91246 5.78766 5.35004 5.35007C5.78763 4.91249 6.38112 4.66666 6.99996 4.66666C7.6188 4.66666 8.21229 4.91249 8.64988 5.35007C9.08746 5.78766 9.33329 6.38115 9.33329 6.99999ZM8.16663 6.99999C8.16663 7.30941 8.04371 7.60616 7.82492 7.82495C7.60612 8.04374 7.30938 8.16666 6.99996 8.16666C6.69054 8.16666 6.39379 8.04374 6.175 7.82495C5.95621 7.60616 5.83329 7.30941 5.83329 6.99999C5.83329 6.69057 5.95621 6.39382 6.175 6.17503C6.39379 5.95624 6.69054 5.83332 6.99996 5.83332C7.30938 5.83332 7.60612 5.95624 7.82492 6.17503C8.04371 6.39382 8.16663 6.69057 8.16663 6.99999Z" fill="black" fill-opacity="0.5"/>
                  <path fill-rule="evenodd" clip-rule="evenodd" d="M6.99996 1.75C10.262 1.75 13.0025 3.98067 13.7795 7C13.0025 10.0193 10.262 12.25 6.99996 12.25C3.73796 12.25 0.997459 10.0193 0.220459 7C0.997459 3.98067 3.73796 1.75 6.99996 1.75ZM6.99996 11.0833C4.38896 11.0833 2.17638 9.36717 1.43321 7C2.17638 4.63283 4.38896 2.91667 6.99996 2.91667C9.61096 2.91667 11.8235 4.63283 12.5667 7C11.8235 9.36717 9.61096 11.0833 6.99996 11.0833Z" fill="black" fill-opacity="0.5"/>
                  </svg>

                  <p>
                  <strong>' . $randomViewers . '</strong> человек интересовались этим товаром сегодня</p>
                </div>

                <div class="product-hero__payments">
                  <span class="product-hero__pay-logo">
                    <img src="/local/image/product/02.svg" alt=""  > 
                  </span>
                  <span class="product-hero__pay-logo">
                    <img src="/local/image/product/03.svg" alt=""  > 
                  </span>
                  <span class="product-hero__pay-logo">
                    <img src="/local/image/product/04.svg" alt=""  > 
                  </span>
                  <span class="product-hero__pay-logo">
                    <img src="/local/image/product/05.svg" alt="" > 
                  </span>
                  <span class="product-hero__pay-logo">
                    <img src="/local/image/product/06.svg" alt=""  > 
                  </span>
                  <span class="product-hero__pay-logo">
                    <img src="/local/image/product/07.svg" alt="" > 
                  </span>
                </div>
<div id="bx_basket_div_' . $elId . '" class="basket_props_block" style="display:none;"></div>

<div class="product-hero__one-btn">
    <span class="product-hero__one-click btn btn-default white btn-lg type_block transition_bg one_click"
        data-item="' . $elId . '"
        data-iblockid="17"
        data-quantity="1"
        onclick="oneClickBuy(\'' . $elId . '\', \'17\', this)">
        <span>КУПИТЬ В 1 КЛИК</span>
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                  <path d="M4.61333 4.63733L3.63333 3.64867M9.83933 4.63733L10.8193 3.64867M3.63267 10.902L4.61267 9.91267M7.226 3.31933V2M3.306 7.27533H2M11.25 11.224L13.7927 10.22C13.854 10.1955 13.9066 10.1531 13.9436 10.0984C13.9807 10.0436 14.0005 9.97908 14.0005 9.913C14.0005 9.84692 13.9807 9.78236 13.9436 9.72764C13.9066 9.67292 13.854 9.63055 13.7927 9.606L7.68267 7.196C7.62318 7.17298 7.55828 7.1678 7.4959 7.1811C7.43352 7.1944 7.37637 7.2256 7.33145 7.27087C7.28653 7.31615 7.25578 7.37354 7.24297 7.43602C7.23016 7.49851 7.23585 7.56337 7.25933 7.62267L9.64733 13.79C9.75533 14.07 10.1473 14.07 10.2553 13.79L11.25 11.224Z" stroke="black" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                  </svg>
    </span>
</div>';

    // Новая верстка
    $newBlock = '
<section class="product-hero">
    <div class="_container">
        <div class="product-hero__grid">

            <div class="product-hero__left">
                <h1 class="product-hero__title">' . $name . '</h1>
                <div class="product-hero__gallery-wrap">
                    <div class="product-gallery__main-wrap">' . $stickersHtml . '<div class="swiper product-gallery__main" id="productGalleryMain">
                            <div class="swiper-wrapper">
                                ' . $slidesHtml . '
                            </div>
                            ' . ($discountPct ? '<span class="product-gallery__badge">' . $discountPct . '</span>' : '') . '
                        </div>
                    </div>
                    <div class="product-gallery__thumbs-col">
                        <div class="product-gallery__thumbs-wrap">
                            ' . $thumbsHtml . '
                        </div>
                    </div>
                </div>
            </div>

            <div class="product-hero__middle">
                <div class="product-hero__desc-card">
                    <div class="product-hero__desc-head">
                        <h2 class="product-hero__desc-heading">Описание</h2>
                        <div class="product-hero__desc-img">' . ($brandImg ? '<a href="' . htmlspecialchars($brandUrl) . '"><img src="' . htmlspecialchars($brandImg) . '" alt="" loading="lazy"></a>' : '') . '</div>
                    </div>
                    <div class="product-hero__fbadges">
                        <div class="product-hero__fbadge product-hero__fbadge--rating">
                            <div class="product-hero__fbadge-top">
                             <div class="product-hero__arr">
                               <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
<path fill-rule="evenodd" clip-rule="evenodd" d="M15.974 7.03L14.784 4.066C13.776 1.556 10.224 1.556 9.21601 4.066L8.02601 7.03L4.83901 7.246C2.14101 7.429 1.04301 10.807 3.11901 12.541L5.56901 14.589L4.79001 17.687C4.13001 20.31 7.00401 22.397 9.29501 20.96L12 19.262L14.705 20.96C16.995 22.398 19.87 20.31 19.21 17.687L18.43 14.589L20.882 12.541C22.957 10.807 21.859 7.429 19.162 7.246L15.974 7.03ZM12.928 4.81C12.592 3.974 11.408 3.974 11.072 4.81L9.64801 8.359C9.57793 8.5335 9.46006 8.6847 9.30795 8.79525C9.15583 8.9058 8.97562 8.97122 8.78801 8.984L4.97401 9.242C4.07401 9.303 3.70901 10.43 4.40001 11.008L7.33401 13.458C7.47819 13.5786 7.58543 13.7375 7.64345 13.9163C7.70147 14.0951 7.7079 14.2867 7.66201 14.469L6.73001 18.176C6.51001 19.05 7.46801 19.746 8.23101 19.267L11.468 17.235C11.6274 17.1349 11.8118 17.0817 12 17.0817C12.1882 17.0817 12.3726 17.1349 12.532 17.235L15.769 19.267C16.532 19.747 17.49 19.05 17.27 18.177L16.338 14.47C16.2919 14.2875 16.2982 14.0958 16.3563 13.9168C16.4143 13.7377 16.5217 13.5787 16.666 13.458L19.6 11.008C20.291 10.429 19.925 9.303 19.026 9.242L15.213 8.984C15.0254 8.97122 14.8452 8.9058 14.6931 8.79525C14.541 8.6847 14.4231 8.5335 14.353 8.359L12.927 4.81H12.928Z" fill="black"/>
</svg>

                                <strong>5.0</strong>
                                </div>
                            </div>
                            <span>Отличный товар по отзывам покупателей</span>
                        </div>
                        <div class="product-hero__fbadge product-hero__fbadge--ship">
                            <div class="product-hero__fbadge-top">
                               <svg width="36" height="36" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg">
<path d="M25.5 30C27.1569 30 28.5 28.6569 28.5 27C28.5 25.3431 27.1569 24 25.5 24C23.8431 24 22.5 25.3431 22.5 27C22.5 28.6569 23.8431 30 25.5 30Z" stroke="black" stroke-width="2"/>
<path d="M10.5 30C12.1569 30 13.5 28.6569 13.5 27C13.5 25.3431 12.1569 24 10.5 24C8.84315 24 7.5 25.3431 7.5 27C7.5 28.6569 8.84315 30 10.5 30Z" stroke="black" stroke-width="2"/>
<path d="M7.5 26.958C5.8545 26.877 4.83 26.6325 4.098 25.902C3.366 25.1715 3.123 24.1455 3.042 22.5M13.5 27H22.5M28.5 26.958C30.1455 26.877 31.17 26.6325 31.902 25.902C33 24.8025 33 23.0355 33 19.5V16.5H25.95C24.8325 16.5 24.2745 16.5 23.823 16.353C23.3728 16.2067 22.9636 15.9559 22.6288 15.6212C22.2941 15.2864 22.0433 14.8772 21.897 14.427C21.75 13.9755 21.75 13.4175 21.75 12.3C21.75 10.6245 21.75 9.7875 21.5295 9.1095C21.31 8.43416 20.9339 7.82035 20.4318 7.31823C19.9297 6.81611 19.3158 6.43995 18.6405 6.2205C17.9625 6 17.1255 6 15.45 6H3M3 12H12M3 16.5H9" stroke="black" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
<path d="M21.75 9H24.4815C26.6655 9 27.756 9 28.644 9.531C29.5335 10.0605 30.051 11.022 31.086 12.945L33 16.5" stroke="black" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
</svg>

                            </div>
                            <span>Упакуем и отправим в день заказа</span>
                        </div>
                        <div class="product-hero__fbadge product-hero__fbadge--quality">
                            <div class="product-hero__fbadge-top">
                              <svg width="32" height="32" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
<path d="M4 13.8893C4 9.62532 4 7.49332 4.504 6.77599C5.00667 6.05999 7.01067 5.37332 11.02 4.00132L11.784 3.73999C13.8733 3.02399 14.9173 2.66666 16 2.66666C17.0827 2.66666 18.1267 3.02399 20.216 3.73999L20.98 4.00132C24.9893 5.37332 26.9933 6.05999 27.496 6.77599C28 7.49332 28 9.62666 28 13.8893V15.988C28 23.5053 22.348 27.1547 18.8013 28.7027C17.84 29.1227 17.36 29.3333 16 29.3333C14.64 29.3333 14.16 29.1227 13.1987 28.7027C9.652 27.1533 4 23.5067 4 15.988V13.8893Z" stroke="black" stroke-width="2"/>
<path d="M14.4813 11.1506C15.1573 9.93865 15.4947 9.33331 16 9.33331C16.5053 9.33331 16.8427 9.93865 17.5187 11.1506L17.692 11.464C17.8853 11.8093 17.9813 11.9813 18.1307 12.0946C18.28 12.208 18.4667 12.2506 18.84 12.3346L19.1787 12.412C20.4907 12.708 21.1467 12.8573 21.3027 13.3586C21.4587 13.8613 21.012 14.384 20.1173 15.4293L19.8853 15.7C19.632 15.9973 19.5053 16.1453 19.448 16.3293C19.3907 16.5133 19.4093 16.712 19.448 17.108L19.4827 17.468C19.6187 18.864 19.6853 19.5613 19.2773 19.872C18.8693 20.1826 18.2547 19.8986 17.0267 19.3346L16.708 19.188C16.36 19.028 16.1853 18.9466 16 18.9466C15.8147 18.9466 15.64 19.0266 15.292 19.1866L14.9733 19.3333C13.7467 19.9 13.1307 20.1826 12.7227 19.872C12.3147 19.5613 12.3813 18.864 12.5173 17.4693L12.552 17.108C12.5907 16.712 12.6093 16.5133 12.552 16.3293C12.4947 16.1453 12.368 15.996 12.1147 15.7L11.8827 15.4293C10.9893 14.384 10.5413 13.8613 10.6973 13.3586C10.8533 12.8573 11.5093 12.708 12.8213 12.412L13.16 12.3346C13.5333 12.2506 13.72 12.208 13.8693 12.0946C14.0187 11.9813 14.1147 11.8093 14.3067 11.464L14.4813 11.1506Z" stroke="black" stroke-width="2"/>
</svg>

                            </div>
                            <span>Оригинальное качество и гарантия</span>
                        </div>
                    </div>
                    <div class="product-hero__desc-text">
                        ' . ($descText ? '<p>' . strip_tags($descText) . '</p>' : '') . '
                    </div>
                    <a href="#" class="product-hero__desc-more" id="scrollToDetail">Смотреть полное описание</a>
                </div>
            </div>

            <div class="product-hero__right">

                <div class="product-hero__stock ' . ($inStock ? 'product-hero__stock--in' : 'product-hero__stock--out') . '">
                    ' . $stockText . '
                </div>

                <div class="product-hero__price-block">
                    <span class="product-hero__price">' . $priceFormatted . ' ₽</span>
                    ' . ($priceOldFormatted ? '
                    <div class="product-hero__price-aside">
                        <span class="product-hero__discount-badge">' . $discountPct . '</span>
                        <span class="product-hero__price-old">' . $priceOldFormatted . ' ₽</span>
                    </div>' : '') . '
                </div>

                ' . $basketBlock . '

                <div class="product-hero__questions">
                    <h4 class="product-hero__questions-title">ОСТАЛИСЬ ВОПРОСЫ?</h4>
                    <div class="product-hero__questions-row">
                        <div class="product-hero__msn-btns">
                            <a href="#" class="product-hero__msn-btn product-hero__msn-btn--max" aria-label="MAX">
                                <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
<g clip-path="url(#clip0_723_307)">
<path d="M7.81336 1.18664C3.75724 1.39858 1.07975 4.57969 1.24891 8.59108C1.3228 10.3469 2.02863 11.8577 2.19586 13.5241C2.23863 13.9558 2.11419 14.4886 2.61197 14.6772C3.22447 14.9086 4.16363 14.5197 4.67697 14.1639C4.85197 14.0452 5.01919 13.9072 5.14752 13.7361C5.67836 14.088 6.18197 14.4283 6.81391 14.58C9.59641 15.2469 12.6453 13.7205 14.0006 11.2686C16.5478 6.66219 13.1042 0.910526 7.81336 1.18664ZM6.23836 10.8C6.01863 10.9711 5.80669 11.2044 5.56363 11.3386C5.21169 11.5272 5.1028 11.3308 4.97058 11.0197C4.55447 10.03 4.50391 8.34414 4.74697 7.30775C5.07363 5.89803 6.16447 4.65747 7.66363 4.52525C9.1803 4.39108 10.5881 5.16108 11.2239 6.55136C12.6317 9.64497 9.02863 12.6997 6.23836 10.8019V10.8Z" fill="#6323E4"/>
</g>
<defs>
<clipPath id="clip0_723_307">
<rect width="14" height="14" fill="white" transform="translate(1 1)"/>
</clipPath>
</defs>
</svg>

                            </a>
                            <a href="https://t.me/Rishat_Ibatullin" target="_blank" class="product-hero__msn-btn product-hero__msn-btn--tg" aria-label="Telegram">
                                <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
<path fill-rule="evenodd" clip-rule="evenodd" d="M0.967207 7.18552C4.72003 5.47784 7.2286 4.37409 8.49292 3.83264C12.0651 2.29157 12.8077 2.02083 13.2893 2C13.3896 2 13.6305 2.02083 13.791 2.14578C13.9115 2.24991 13.9516 2.39569 13.9716 2.49981C13.9917 2.60394 14.0117 2.83302 13.9917 3.02045C13.791 5.12381 12.9683 10.2676 12.5267 12.621C12.3461 13.6205 11.9848 13.9537 11.6437 13.9954C10.9011 14.0579 10.3192 13.4748 9.5967 12.9958C8.47285 12.2252 7.83066 11.7462 6.72689 10.9966C5.46257 10.1219 6.28537 9.64291 7.00785 8.87237C7.18846 8.66411 10.4998 5.56114 10.56 5.26958C10.56 5.22793 10.58 5.10299 10.4998 5.04051C10.4195 4.97803 10.3192 4.99885 10.2389 5.01968C10.1184 5.04051 8.31231 6.29002 4.8003 8.74741C4.27851 9.12227 3.81694 9.28888 3.3955 9.28888C2.93392 9.28888 2.0509 9.01815 1.38865 8.78907C0.585899 8.51834 -0.0562928 8.37256 0.0039143 7.91441C0.0440454 7.68533 0.365146 7.43542 0.967207 7.18552Z" fill="#10A9FF"/>
</svg>

                            </a>
                        </div>
                        <span class="product-hero__questions-text">Напишите нам в мессенджеры, или оставьте телефон и мы перезвоним</span>
                    </div>
                    <button class="product-hero__callback-btn btn btn-default white btn-lg type_block transition_bg"
                        data-event="jqm" data-param-form_id="CALLBACK" data-name="callback" type="button">
                        <span>ОБРАТНЫЙ ЗВОНОК</span>
                        <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
              <g clip-path="url(#clip0_723_320)">
              <path d="M3.65398 1.32799C3.59495 1.25205 3.52043 1.18954 3.43538 1.14461C3.35034 1.09969 3.2567 1.07337 3.1607 1.06741C3.0647 1.06145 2.96853 1.07599 2.87858 1.11005C2.78863 1.14412 2.70695 1.19693 2.63898 1.26499L1.60498 2.29999C1.12198 2.78399 0.943983 3.46899 1.15498 4.06999C2.03171 6.5571 3.45614 8.8154 5.32298 10.678C7.18557 12.5448 9.44387 13.9693 11.931 14.846C12.532 15.057 13.217 14.879 13.701 14.396L14.735 13.362C14.803 13.294 14.8559 13.2123 14.8899 13.1224C14.924 13.0324 14.9385 12.9363 14.9326 12.8403C14.9266 12.7443 14.9003 12.6506 14.8554 12.5656C14.8104 12.4805 14.7479 12.406 14.672 12.347L12.365 10.553C12.2838 10.4902 12.1894 10.4466 12.089 10.4255C11.9885 10.4043 11.8846 10.4062 11.785 10.431L9.59498 10.978C9.30264 11.0506 8.99651 11.0464 8.70623 10.966C8.41594 10.8856 8.15132 10.7316 7.93798 10.519L5.48198 8.06199C5.26916 7.84875 5.115 7.58418 5.03441 7.29389C4.95382 7.0036 4.94954 6.69742 5.02198 6.40499L5.56998 4.21499C5.59474 4.11537 5.59663 4.01145 5.5755 3.911C5.55437 3.81055 5.51078 3.71619 5.44798 3.63499L3.65398 1.32799ZM1.88398 0.51099C2.05898 0.335939 2.26921 0.20012 2.50072 0.112551C2.73223 0.0249819 2.97973 -0.0123334 3.22676 0.00308286C3.4738 0.0184991 3.71474 0.0862943 3.93356 0.201967C4.15239 0.317639 4.34411 0.478541 4.49598 0.67399L6.28998 2.97999C6.61898 3.40299 6.73498 3.95399 6.60498 4.47399L6.05798 6.66399C6.0299 6.77743 6.03153 6.89619 6.0627 7.00882C6.09388 7.12145 6.15356 7.22414 6.23598 7.30699L8.69298 9.76399C8.77593 9.84658 8.87879 9.90636 8.99161 9.93754C9.10443 9.96872 9.2234 9.97026 9.33698 9.94199L11.526 9.39499C11.7826 9.3312 12.0504 9.3264 12.3091 9.38096C12.5679 9.43552 12.8109 9.54801 13.02 9.70999L15.326 11.504C16.155 12.149 16.231 13.374 15.489 14.115L14.455 15.149C13.715 15.889 12.609 16.214 11.578 15.851C8.93865 14.9236 6.54252 13.4127 4.56798 11.431C2.58636 9.45674 1.07553 7.06096 0.147983 4.42199C-0.214017 3.39199 0.110983 2.28499 0.850983 1.54499L1.88398 0.51099Z" fill="black" fill-opacity="0.5"/>
              <path fill-rule="evenodd" clip-rule="evenodd" d="M12.5 1C12.6326 1 12.7598 1.05268 12.8536 1.14645C12.9473 1.24021 13 1.36739 13 1.5V3H14.5C14.6326 3 14.7598 3.05268 14.8536 3.14645C14.9473 3.24021 15 3.36739 15 3.5C15 3.63261 14.9473 3.75979 14.8536 3.85355C14.7598 3.94732 14.6326 4 14.5 4H13V5.5C13 5.63261 12.9473 5.75979 12.8536 5.85355C12.7598 5.94732 12.6326 6 12.5 6C12.3674 6 12.2402 5.94732 12.1464 5.85355C12.0527 5.75979 12 5.63261 12 5.5V4H10.5C10.3674 4 10.2402 3.94732 10.1464 3.85355C10.0527 3.75979 10 3.63261 10 3.5C10 3.36739 10.0527 3.24021 10.1464 3.14645C10.2402 3.05268 10.3674 3 10.5 3H12V1.5C12 1.36739 12.0527 1.24021 12.1464 1.14645C12.2402 1.05268 12.3674 1 12.5 1Z" fill="black" fill-opacity="0.5"/>
              </g>
              <defs>
              <clipPath id="clip0_723_320">
              <rect width="16" height="16" fill="white"/>
              </clipPath>
              </defs>
              </svg>
                    </button>
                </div>

            </div>
        </div>
    </div>
</section>
<script>
(function() {
    var btn = document.getElementById("scrollToDetail");
    if (btn) {
        btn.addEventListener("click", function(e) {
            e.preventDefault();
            var target = document.querySelector(".catalog_detail.detail.js-notice-block.element_custom");
            if (target) {
                var offset = target.getBoundingClientRect().top + window.pageYOffset - 80;
                window.scrollTo({ top: offset, behavior: "smooth" });
            }
        });
    }
}());
</script>
<!-- PRODUCT_HERO_INSERTED -->';

    // Вставляем новый блок сразу после секции page-top
    $new = preg_replace(
        '/(<section[^>]+class="page-top[^"]*"[^>]*>.*?<\/section>)/is',
        '$1' . $newBlock,
        $content,
        1
    );
    if ($new !== null) $content = $new;

    // Убираем h1 из page-top-main
    $content = preg_replace(
        '/<div class="page-top-main">.*?<\/div>/is',
        '',
        $content
    );

    // Убираем старый блок .item_main_info
   // Вырезаем sku_props из item_main_info
    $skuProps = '';
    if (preg_match('/<div[^>]+class="[^"]*sku_props[^"]*"[^>]*>.*?<\/div>\s*<\/div>/is', $content, $skuMatch)) {
        $skuProps = $skuMatch[0];
    }

    // Удаляем старый блок item_main_info
    $new2 = preg_replace(
        '/<div[^>]+class="[^"]*item_main_info[^"]*"[^>]*>.*?<div class="clearleft"><\/div>\s*<\/div>/is',
        '',
        $content
    );
    if ($new2 !== null) $content = $new2;

    // Вставляем sku_props перед блоком цены
    if ($skuProps) {
        $content = str_replace(
            '<div class="product-hero__price-block">',
            $skuProps . '<div class="product-hero__price-block">',
            $content
        );
    }
}


AddEventHandler("main", "OnPageStart", "handleSearchAjax");

function handleSearchAjax()
{
    if (
        isset($_GET['ajax_search']) &&
        isset($_GET['q']) &&
        !empty($_GET['q'])
    ) {
        $query = trim($_GET['q']);

        $arFilter = array(
            'IBLOCK_ID'  => 17,
            'ACTIVE'     => 'Y',
            '%NAME'      => $query,
        );

        $rsEl = CIBlockElement::GetList(
            array('SORT' => 'ASC'),
            $arFilter,
            false,
            array('nTopCount' => 10),
            array('ID', 'NAME', 'DETAIL_PAGE_URL', 'PREVIEW_PICTURE')
        );

        $items = array();
        while ($arEl = $rsEl->GetNext()) {
            $img = '';
            if (!empty($arEl['PREVIEW_PICTURE'])) {
                $p = CFile::GetFileArray($arEl['PREVIEW_PICTURE']);
                if ($p) $img = $p['SRC'];
            }

            // Цена
            $arPrice = CPrice::GetBasePrice((int)$arEl['ID']);
            $price = $arPrice ? number_format((float)$arPrice['PRICE'], 0, '.', ' ') . ' ₽' : '';

            $items[] = array(
                'title' => $arEl['NAME'],
                'url'   => $arEl['DETAIL_PAGE_URL'],
                'img'   => $img,
                'price' => $price,
            );
        }

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array('items' => $items), JSON_UNESCAPED_UNICODE);
        die();
    }
}