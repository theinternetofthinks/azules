{if isset($custom_attributes_groups) && $custom_attributes_groups}
    <div class="product-variants custom-attributes-wrapper" data-cpa-combinations="{$cpa_combinations_json|escape:'html':'UTF-8'}">
        {foreach from=$custom_attributes_groups item=group}
            <div class="attribute-group-item" data-group-id="{$group.id_attribute_group}">
                <span class="attribute-group-title">{$group.public_name}</span>

                {if $group.group_type == 'color'}
                    <div class="custom-colors-container">
                        {foreach from=$group.attributes item=attribute}

                            {assign var="clean_name" value=$attribute.attribute_name|lower}
                            {assign var="clean_name" value=$clean_name|regex_replace:'/á|Á/':'a'}
                            {assign var="clean_name" value=$clean_name|regex_replace:'/é|É/':'e'}
                            {assign var="clean_name" value=$clean_name|regex_replace:'/í|Í/':'i'}
                            {assign var="clean_name" value=$clean_name|regex_replace:'/ó|Ó/':'o'}
                            {assign var="clean_name" value=$clean_name|regex_replace:'/ú|Ú/':'u'}
                            {assign var="clean_name" value=$clean_name|replace:' ':'-'}

                            <label class="tooltip custom-color-item {if $attribute.selected}selected-attr{/if}" title="{$attribute.attribute_name}" data-tooltip="{$attribute.attribute_name}">
                                <input type="radio" class="input-variant-selector" name="group[{$group.id_attribute_group}]" value="{$attribute.id_attribute}" {if $attribute.selected}checked="checked" {/if} />
                                <span class="color-swatch-circle {$clean_name}" style="background-color: {$attribute.attribute_color};"></span>
                            </label>
                        {/foreach}
                    </div>
                {else}
                    <div class="custom-sizes-container">
                        {foreach from=$group.attributes item=attribute}
                            <label class="custom-size-item {if $attribute.selected}selected-attr{/if}">
                                <input type="radio" class="input-variant-selector" name="group[{$group.id_attribute_group}]" value="{$attribute.id_attribute}" {if $attribute.selected}checked="checked" {/if} />
                                <span class="size-box-text">{$attribute.attribute_name}</span>
                            </label>
                        {/foreach}
                    </div>
                {/if}
            </div>
        {/foreach}
    </div>

    <style>
        .custom-attributes-wrapper {
            margin: 20px 0;
        }

        .attribute-group-item {
            margin-bottom: 20px;
        }

        .attribute-group-title {
            display: block;
            font-weight: bold;
            font-size: 13px;
            text-transform: uppercase;
            margin-bottom: 8px;
            color: #333;
            letter-spacing: 0.5px;
        }

        /* Ocultamos por completo el radio button nativo horrendo */
        .input-variant-selector {
            position: absolute;
            opacity: 0;
            width: 0;
            height: 0;
            margin: 0;
        }

        /* DISEÑO DE BOTONES DE TALLA */
        .custom-sizes-container {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .custom-size-item {
            cursor: pointer;
        }

        .size-box-text {
            display: block;
            padding: 10px 18px;
            border: 1px solid #ddd;
            font-size: 14px;
            font-weight: 500;
            text-align: center;
            min-width: 45px;
            background-color: #fff;
            color: #000;
            transition: all 0.2s ease;
        }

        .custom-size-item:hover .size-box-text {
            border-color: #000;
        }

        /* Estado seleccionado (Fondo negro, letra blanca) */
        .custom-size-item.selected-attr .size-box-text {
            background-color: #000;
            border-color: #000;
            color: #fff;
        }

        /* DISEÑO DE CÍRCULOS DE COLOR */
        .custom-colors-container {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .custom-color-item {
            cursor: pointer;
            position: relative;
            display: inline-block;
            padding: 2px;
            border: 1px solid transparent;
            border-radius: 50%;
            transition: all 0.2s ease;
        }

        .custom-color-item.tooltip {
            position: relative;
            opacity: 1;
            z-index: 9;
        }

        .custom-color-item.tooltip:hover::after {
            content: attr(data-tooltip);
            position: absolute;
            bottom: 120%;
            left: 50%;
            transform: translateX(-50%);
            background: #333;
            color: #fff;
            padding: 6px 10px;
            border-radius: 4px;
            font-size: 12px;
            white-space: nowrap;
            z-index: 10;
        }

        .color-swatch-circle {
            display: block;
            width: 28px;
            height: 28px;
            border-radius: 50%;
            border: 1px solid rgba(0, 0, 0, 0.15);
        }

        .color-swatch-circle.negro {
            background: #000;
        }

        .color-swatch-circle.skulls {
            background: #333;
        }

        .color-swatch-circle.gris {
            background: #333;
        }

        .color-swatch-circle.azulina {
            background: #3F88C5;
        }

        .color-swatch-circle.rojo {
            background: #E60000;
        }

        .color-swatch-circle.azul-marino {
            background: #000080;
        }

        .color-swatch-circle.marron {
            background: #8B4513;
        }

        .color-swatch-circle[class*="beige"],
        .color-swatch-circle.beige {
            background: #F5F5DC;
        }

        .color-swatch-circle.verde-kaki {
            background: #78866B;
        }

        .color-swatch-circle.naranja {
            background: #FFA500;
        }

        .color-swatch-circle.verde-botella {
            background: #006A4E;
        }

        .color-swatch-circle[class*="antracita"] {
            background: #2b2b2b;
        }

        .color-swatch-circle[class*="azul"],
        .color-swatch-circle[class*="marino"] {
            background: #000080;
        }

        .color-swatch-circle[class*="amarillo"] {
            background: #FFD700;
        }

        .color-swatch-circle[class*="royal"] {
            background: #4169E1;
        }

        .color-swatch-circle[class*="turquesa"] {
            background: #40E0D0;
        }

        .color-swatch-circle[class*="verde-helecho"] {
            background: #4F7942;
        }

        .color-swatch-circle[class*="roseton"] {
            background: #C08081;
        }

        .blanco {
            background: #fff;
        }

        .celeste {
            background: #00BFFF;
        }

        .custom-color-item:hover {
            border-color: #999;
        }

        /* Estado seleccionado (Añade un aro exterior negro alrededor del círculo) */
        .custom-color-item.selected-attr {
            border-color: #000;
        }

        /* colores miniaturas */
        /* ============================================================
   Colores de las miniaturas de color (.color-swatch-circle)
   Generado a partir del listado de atributos del grupo 8 (Color).
   Se usa [class~="..."] (coincidencia exacta de clase): a diferencia de
   [class*="..."], "azul" no pinta también "azul-marino" o "azulina", y sí
   funciona con clases que empiezan por número ("001-negro").
   Formato de clase comprobado en la tienda: minúsculas y cada espacio
   cambiado por "-" ("Gris marengo / 139" -> "gris-marengo-/-139").
   Si el nombre lleva acentos se añade también la variante sin acentos.
   La clase va duplicada (.color-swatch-circle.color-swatch-circle) para
   ganar en especificidad a las reglas [class*="..."] que ya existan.
   ============================================================ */

        .color-swatch-circle {
            background-size: cover;
        }

        .color-swatch-circle.color-swatch-circle[class~="0-negro"] {
            /* 0 Negro */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="00-negro"] {
            /* 00 Negro */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="001-negro"] {
            /* 001 Negro */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="01-blanco"] {
            /* 01 Blanco */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="010355-blanco/amarillo/marino"] {
            /* 010355 Blanco/Amarillo/Marino */
            background: linear-gradient(135deg, #FFFFFF 0% 33%, #F5D000 33% 67%, #1B2A4A 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="014702-blanco/gris/negro"] {
            /* 014702 Blanco/Gris/Negro */
            background: linear-gradient(135deg, #FFFFFF 0% 33%, #8C8C8C 33% 67%, #1A1A1A 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="0155-blanco/marino"] {
            /* 0155 Blanco/Marino */
            background: linear-gradient(135deg, #FFFFFF 0% 50%, #1B2A4A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="0156-blanco/verde-botella"] {
            /* 0156 Blanco/Verde Botella */
            background: linear-gradient(135deg, #FFFFFF 0% 50%, #0B4F2C 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="0157-blanco/granate"] {
            /* 0157 Blanco/Granate */
            background: linear-gradient(135deg, #FFFFFF 0% 50%, #7B1E2B 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="016005-blanco/rojo/royal"] {
            /* 016005 Blanco/Rojo/Royal */
            background: linear-gradient(135deg, #FFFFFF 0% 33%, #D32F2F 33% 67%, #2948D3 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="02-negro"] {
            /* 02 Negro */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="02-verde"] {
            /* 02 Verde */
            background: #2E8B3E;
        }

        .color-swatch-circle.color-swatch-circle[class~="0201-negro/blanco"] {
            /* 0201 Negro/Blanco */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #FFFFFF 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="0202-negro/negro"] {
            /* 0202 Negro/Negro */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="021-blanco"] {
            /* 021 Blanco */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="05-celeste"] {
            /* 05 Celeste */
            background: #9AD1F0;
        }

        .color-swatch-circle.color-swatch-circle[class~="05-royal"] {
            /* 05 Royal */
            background: #2948D3;
        }

        .color-swatch-circle.color-swatch-circle[class~="0503-royal/amarillo"] {
            /* 0503 Royal/Amarillo */
            background: linear-gradient(135deg, #2948D3 0% 50%, #F5D000 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="07-blanco"] {
            /* 07 Blanco */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="074--c-camo"] {
            /* 074 -C Camo · camuflaje */
            background: linear-gradient(135deg, #4B5320 0 25%, #8A7F5A 25% 50%, #3A3A2A 50% 75%, #6B7A2F 75%);
        }

        .color-swatch-circle.color-swatch-circle[class~="074-c-camo"] {
            /* 074-C Camo · camuflaje */
            background: linear-gradient(135deg, #4B5320 0 25%, #8A7F5A 25% 50%, #3A3A2A 50% 75%, #6B7A2F 75%);
        }

        .color-swatch-circle.color-swatch-circle[class~="100-white"] {
            /* 100 White */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="1003001a-flores-blanca"] {
            /* 1003001a Flores Blanca */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="1003002c-flores-negra"] {
            /* 1003002c Flores Negra */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="1003002x-flores-rosas"] {
            /* 1003002x Flores Rosas */
            background: #F4A6C1;
        }

        .color-swatch-circle.color-swatch-circle[class~="101-blanco"] {
            /* 101 Blanco */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="101-natural"] {
            /* 101 Natural */
            background: #EFE6D2;
        }

        .color-swatch-circle.color-swatch-circle[class~="102-blanco"] {
            /* 102 Blanco */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="103-azulina"] {
            /* 103 Azulina */
            background: #3A6FD8;
        }

        .color-swatch-circle.color-swatch-circle[class~="103-sand"] {
            /* 103 Sand */
            background: #D8C49A;
        }

        .color-swatch-circle.color-swatch-circle[class~="104---off-white"] {
            /* 104 - Off White */
            background: linear-gradient(135deg, #1B2A4A 0% 50%, #F6F3EA 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="104-marino"] {
            /* 104 Marino */
            background: #1B2A4A;
        }

        .color-swatch-circle.color-swatch-circle[class~="104-marrón"],
        .color-swatch-circle.color-swatch-circle[class~="104-marron"] {
            /* 104 Marrón */
            background: #6B4226;
        }

        .color-swatch-circle.color-swatch-circle[class~="105-rojo"] {
            /* 105 Rojo */
            background: #D32F2F;
        }

        .color-swatch-circle.color-swatch-circle[class~="106-rosa"] {
            /* 106 Rosa */
            background: #F4A6C1;
        }

        .color-swatch-circle.color-swatch-circle[class~="107-celeste"] {
            /* 107 Celeste */
            background: #9AD1F0;
        }

        .color-swatch-circle.color-swatch-circle[class~="108-verde"] {
            /* 108 Verde */
            background: #2E8B3E;
        }

        .color-swatch-circle.color-swatch-circle[class~="109-gris"] {
            /* 109 Gris */
            background: #8C8C8C;
        }

        .color-swatch-circle.color-swatch-circle[class~="110-azul-danubio"] {
            /* 110 Azul Danubio */
            background: linear-gradient(135deg, #1F5FBF 0% 50%, #4A7FB0 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="110-beige"] {
            /* 110 Beige */
            background: #F5F5DC;
        }

        .color-swatch-circle.color-swatch-circle[class~="110-gris-/-azul-marino"] {
            /* 110 Gris / Azul Marino */
            background: linear-gradient(135deg, #8C8C8C 0% 50%, #1B2A4A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="111-amarillo"] {
            /* 111 Amarillo */
            background: #F5D000;
        }

        .color-swatch-circle.color-swatch-circle[class~="112-burdeos"] {
            /* 112 Burdeos */
            background: #6D1A2A;
        }

        .color-swatch-circle.color-swatch-circle[class~="114-beige"] {
            /* 114-Beige */
            background: #F5F5DC;
        }

        .color-swatch-circle.color-swatch-circle[class~="115-turquesa"] {
            /* 115 Turquesa */
            background: #30C5C0;
        }

        .color-swatch-circle.color-swatch-circle[class~="116-naranja"] {
            /* 116 Naranja */
            background: #F57C00;
        }

        .color-swatch-circle.color-swatch-circle[class~="116-beige-matizado"] {
            /* 116-Beige matizado */
            background: #F5F5DC;
        }

        .color-swatch-circle.color-swatch-circle[class~="117-gris-perla"] {
            /* 117 Gris Perla */
            background: #D4D4D2;
        }

        .color-swatch-circle.color-swatch-circle[class~="118-verde-botella"] {
            /* 118 Verde botella */
            background: #0B4F2C;
        }

        .color-swatch-circle.color-swatch-circle[class~="119-malva"] {
            /* 119 Malva */
            background: #B784A7;
        }

        .color-swatch-circle.color-swatch-circle[class~="11a---artic"] {
            /* 11A - Artic */
            background: #D8EEF5;
        }

        .color-swatch-circle.color-swatch-circle[class~="12-rojo"] {
            /* 12 Rojo */
            background: #D32F2F;
        }

        .color-swatch-circle.color-swatch-circle[class~="12001-coral/blanco"] {
            /* 12001 Coral/Blanco */
            background: linear-gradient(135deg, #FF7F50 0% 50%, #FFFFFF 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="121-verde-oliva"] {
            /* 121 Verde Oliva */
            background: #6B7A2F;
        }

        .color-swatch-circle.color-swatch-circle[class~="122-vainilla"] {
            /* 122 Vainilla */
            background: #F3E5AB;
        }

        .color-swatch-circle.color-swatch-circle[class~="123-beige-cuerda"] {
            /* 123 Beige cuerda */
            background: #F5F5DC;
        }

        .color-swatch-circle.color-swatch-circle[class~="123-lila"] {
            /* 123 Lila */
            background: #C8A2C8;
        }

        .color-swatch-circle.color-swatch-circle[class~="124-marrón"],
        .color-swatch-circle.color-swatch-circle[class~="124-marron"] {
            /* 124 Marrón */
            background: #6B4226;
        }

        .color-swatch-circle.color-swatch-circle[class~="125-fucsia"] {
            /* 125 Fucsia */
            background: #E0218A;
        }

        .color-swatch-circle.color-swatch-circle[class~="126---dark-beige"] {
            /* 126 - Dark Beige */
            background: #9F9F8F;
        }

        .color-swatch-circle.color-swatch-circle[class~="127-pistacho"] {
            /* 127 Pistacho */
            background: #93C572;
        }

        .color-swatch-circle.color-swatch-circle[class~="128-albero"] {
            /* 128 Albero */
            background: #D9A441;
        }

        .color-swatch-circle.color-swatch-circle[class~="132-blanco-vintage"] {
            /* 132 blanco vintage */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="133-coral"] {
            /* 133 Coral */
            background: #FF7F50;
        }

        .color-swatch-circle.color-swatch-circle[class~="134-plana-fucsia"] {
            /* 134 Plana Fucsia */
            background: #E0218A;
        }

        .color-swatch-circle.color-swatch-circle[class~="136-morado"] {
            /* 136 Morado */
            background: #6A2C91;
        }

        .color-swatch-circle.color-swatch-circle[class~="136-rosa-orquídea"],
        .color-swatch-circle.color-swatch-circle[class~="136-rosa-orquidea"] {
            /* 136-Rosa orquídea */
            background: linear-gradient(135deg, #F4A6C1 0% 50%, #DA70D6 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="138-frambuesa"] {
            /* 138 Frambuesa */
            background: #C2185B;
        }

        .color-swatch-circle.color-swatch-circle[class~="138-rosa-flash"] {
            /* 138 Rosa Flash */
            background: #F4A6C1;
        }

        .color-swatch-circle.color-swatch-circle[class~="139-gris-marengo"] {
            /* 139 Gris Marengo */
            background: #4A4F55;
        }

        .color-swatch-circle.color-swatch-circle[class~="14-verde-esmeralda"] {
            /* 14 verde esmeralda */
            background: #2A9D6F;
        }

        .color-swatch-circle.color-swatch-circle[class~="140-fucsia"] {
            /* 140-Fucsia */
            background: #E0218A;
        }

        .color-swatch-circle.color-swatch-circle[class~="141-crema"] {
            /* 141 Crema */
            background: #F5ECD0;
        }

        .color-swatch-circle.color-swatch-circle[class~="141-rosa-pálido"],
        .color-swatch-circle.color-swatch-circle[class~="141-rosa-palido"] {
            /* 141-Rosa pálido */
            background: #F9CEDD;
        }

        .color-swatch-circle.color-swatch-circle[class~="142-arena"] {
            /* 142 Arena */
            background: #D8C49A;
        }

        .color-swatch-circle.color-swatch-circle[class~="143-agua-marina"] {
            /* 143 Agua Marina */
            background: linear-gradient(135deg, #7FD8C8 0% 50%, #1B2A4A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="144-berenjena"] {
            /* 144 Berenjena */
            background: #4B2142;
        }

        .color-swatch-circle.color-swatch-circle[class~="145-rojo"] {
            /* 145 Rojo */
            background: #D32F2F;
        }

        .color-swatch-circle.color-swatch-circle[class~="145-verde-petróleo"],
        .color-swatch-circle.color-swatch-circle[class~="145-verde-petroleo"] {
            /* 145 Verde petróleo */
            background: #1F5560;
        }

        .color-swatch-circle.color-swatch-circle[class~="146-burdeos"] {
            /* 146 Burdeos */
            background: #6D1A2A;
        }

        .color-swatch-circle.color-swatch-circle[class~="149-verde-caqui"] {
            /* 149 Verde caqui */
            background: linear-gradient(135deg, #2E8B3E 0% 50%, #7A7A52 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="15-celeste-bahia"] {
            /* 15 celeste bahia */
            background: linear-gradient(135deg, #9AD1F0 0% 50%, #2F7FA8 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="15-verde-militar"] {
            /* 15 Verde Militar */
            background: #4B5320;
        }

        .color-swatch-circle.color-swatch-circle[class~="1501-verde-militar/blanco"] {
            /* 1501 Verde Militar/Blanco */
            background: linear-gradient(135deg, #4B5320 0% 50%, #FFFFFF 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="151-camel"] {
            /* 151 Camel */
            background: #C19A6B;
        }

        .color-swatch-circle.color-swatch-circle[class~="151-rosa-jaspeado"] {
            /* 151-Rosa jaspeado */
            background: linear-gradient(135deg, #F4A6C1 0% 50%, #9A9A9A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="152-azul-grisáceo"],
        .color-swatch-circle.color-swatch-circle[class~="152-azul-grisaceo"] {
            /* 152 Azul grisáceo */
            background: linear-gradient(135deg, #1F5FBF 0% 50%, #9A9A9A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="153-azul-petróleo"],
        .color-swatch-circle.color-swatch-circle[class~="153-azul-petroleo"] {
            /* 153 Azul petróleo */
            background: #1F5560;
        }

        .color-swatch-circle.color-swatch-circle[class~="155-verde-agua"] {
            /* 155 Verde agua */
            background: #7FD8C8;
        }

        .color-swatch-circle.color-swatch-circle[class~="157-nude"] {
            /* 157 Nude */
            background: #E8C4A8;
        }

        .color-swatch-circle.color-swatch-circle[class~="159-azul-navy"] {
            /* 159 Azul Navy */
            background: linear-gradient(135deg, #1F5FBF 0% 50%, #1B2A4A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="159-verde-pino"] {
            /* 159 Verde Pino */
            background: linear-gradient(135deg, #2E8B3E 0% 50%, #2C5F3B 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="160-opalo"] {
            /* 160 opalo */
            background: #A8C3BC;
        }

        .color-swatch-circle.color-swatch-circle[class~="161---rojo-vivo"] {
            /* 161 - Rojo Vivo */
            background: #E01E1E;
        }

        .color-swatch-circle.color-swatch-circle[class~="161-rojo-vivo"] {
            /* 161 Rojo vivo */
            background: #E01E1E;
        }

        .color-swatch-circle.color-swatch-circle[class~="164-burdeos-medio"] {
            /* 164 Burdeos medio */
            background: #6D1A2A;
        }

        .color-swatch-circle.color-swatch-circle[class~="17-verde-lab"] {
            /* 17 Verde Lab */
            background: #2E8B3E;
        }

        .color-swatch-circle.color-swatch-circle[class~="170-rosa-antiguo"] {
            /* 170 Rosa antiguo */
            background: #F4A6C1;
        }

        .color-swatch-circle.color-swatch-circle[class~="175-verde-pizarra"] {
            /* 175 Verde Pizarra */
            background: linear-gradient(135deg, #2E8B3E 0% 50%, #5A6470 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="176-azul-ceniza"] {
            /* 176 Azul Ceniza */
            background: linear-gradient(135deg, #1F5FBF 0% 50%, #B2B2AD 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="199-artic-blue"] {
            /* 199 Artic Blue */
            background: linear-gradient(135deg, #D8EEF5 0% 50%, #1F5FBF 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="2-verde"] {
            /* 2 Verde */
            background: #2E8B3E;
        }

        .color-swatch-circle.color-swatch-circle[class~="200-black"] {
            /* 200 Black */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="201-dark-grey"] {
            /* 201 Dark Grey */
            background: #4D4D4D;
        }

        .color-swatch-circle.color-swatch-circle[class~="202-heather-grey"] {
            /* 202 Heather Grey */
            background: #8C8C8C;
        }

        .color-swatch-circle.color-swatch-circle[class~="205-azul"] {
            /* 205 Azul */
            background: #1F5FBF;
        }

        .color-swatch-circle.color-swatch-circle[class~="21-mostaza"] {
            /* 21 mostaza */
            background: #D4A017;
        }

        .color-swatch-circle.color-swatch-circle[class~="219-arena-oscuro"] {
            /* 219 Arena oscuro */
            background: #8C7F64;
        }

        .color-swatch-circle.color-swatch-circle[class~="219-cielo-claro"] {
            /* 219 Cielo Claro */
            background: #C7E6F7;
        }

        .color-swatch-circle.color-swatch-circle[class~="22-naranja-claro"] {
            /* 22 naranja claro */
            background: #FAB773;
        }

        .color-swatch-circle.color-swatch-circle[class~="228-azul-oscuro"] {
            /* 228 Azul Oscuro */
            background: #1E3A6E;
        }

        .color-swatch-circle.color-swatch-circle[class~="23-fucsia"] {
            /* 23 fucsia */
            background: #E0218A;
        }

        .color-swatch-circle.color-swatch-circle[class~="23-plomo"] {
            /* 23 Plomo */
            background: #6E7378;
        }

        .color-swatch-circle.color-swatch-circle[class~="231-agua-marina"] {
            /* 231 Agua Marina */
            background: linear-gradient(135deg, #7FD8C8 0% 50%, #1B2A4A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="231-ebano"] {
            /* 231 Ebano */
            background: #3B2F2F;
        }

        .color-swatch-circle.color-swatch-circle[class~="232-azulina"] {
            /* 232 Azulina */
            background: #3A6FD8;
        }

        .color-swatch-circle.color-swatch-circle[class~="235-lima-push"] {
            /* 235 Lima Push */
            background: #A6D608;
        }

        .color-swatch-circle.color-swatch-circle[class~="236-agua-marina"] {
            /* 236 Agua Marina */
            background: linear-gradient(135deg, #7FD8C8 0% 50%, #1B2A4A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="238-ultramarino"] {
            /* 238 Ultramarino */
            background: #2A3FAE;
        }

        .color-swatch-circle.color-swatch-circle[class~="24-rojo-coral"] {
            /* 24 rojo coral */
            background: linear-gradient(135deg, #D32F2F 0% 50%, #FF7F50 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="240-azul-claro"] {
            /* 240 Azul Claro */
            background: #8EC5F0;
        }

        .color-swatch-circle.color-swatch-circle[class~="241-azul-royal"] {
            /* 241 Azul royal */
            background: #2948D3;
        }

        .color-swatch-circle.color-swatch-circle[class~="243-negro-vigoré"],
        .color-swatch-circle.color-swatch-circle[class~="243-negro-vigore"] {
            /* 243 Negro Vigoré */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="244-denim"] {
            /* 244-Denim */
            background: #3B5B84;
        }

        .color-swatch-circle.color-swatch-circle[class~="245-negro-vigore"] {
            /* 245 NEGRO VIGORE */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="247-azul-marino-vigore"] {
            /* 247 Azul Marino Vigore */
            background: #1B2A4A;
        }

        .color-swatch-circle.color-swatch-circle[class~="248-royal-vigoré"],
        .color-swatch-circle.color-swatch-circle[class~="248-royal-vigore"] {
            /* 248 Royal Vigoré */
            background: #2948D3;
        }

        .color-swatch-circle.color-swatch-circle[class~="25-verde-lima"] {
            /* 25 verde lima */
            background: #A6D608;
        }

        .color-swatch-circle.color-swatch-circle[class~="256-azul-royal"] {
            /* 256 Azul Royal */
            background: #2948D3;
        }

        .color-swatch-circle.color-swatch-circle[class~="259-verde-jaspeado-claro"] {
            /* 259-Verde jaspeado claro */
            background: linear-gradient(135deg, #2E8B3E 0% 50%, #C7C7C7 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="26-morado"] {
            /* 26 morado */
            background: #6A2C91;
        }

        .color-swatch-circle.color-swatch-circle[class~="263-celeste"] {
            /* 263 Celeste */
            background: #9AD1F0;
        }

        .color-swatch-circle.color-swatch-circle[class~="264-fucsia"] {
            /* 264 Fucsia */
            background: #E0218A;
        }

        .color-swatch-circle.color-swatch-circle[class~="264-verde-botella"] {
            /* 264 Verde botella */
            background: #0B4F2C;
        }

        .color-swatch-circle.color-swatch-circle[class~="26730-negro"] {
            /* 26730 Negro */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="268-caqui"] {
            /* 268 Caqui */
            background: #7A7A52;
        }

        .color-swatch-circle.color-swatch-circle[class~="27041-blanco"] {
            /* 27041 Blanco */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="272-verde-pradera"] {
            /* 272-Verde pradera */
            background: #6AA84F;
        }

        .color-swatch-circle.color-swatch-circle[class~="273-celeste"] {
            /* 273 Celeste */
            background: #9AD1F0;
        }

        .color-swatch-circle.color-swatch-circle[class~="274-fucsia"] {
            /* 274 Fucsia */
            background: #E0218A;
        }

        .color-swatch-circle.color-swatch-circle[class~="275-pistacho"] {
            /* 275 Pistacho */
            background: #93C572;
        }

        .color-swatch-circle.color-swatch-circle[class~="28-pistacho"] {
            /* 28 Pistacho */
            background: #93C572;
        }

        .color-swatch-circle.color-swatch-circle[class~="28-turquesa-claro"] {
            /* 28 turquesa claro */
            background: #8DDFDC;
        }

        .color-swatch-circle.color-swatch-circle[class~="280-verde-manzana"] {
            /* 280 Verde manzana */
            background: #8DC63F;
        }

        .color-swatch-circle.color-swatch-circle[class~="280-verde-manzana"] {
            /* 280-Verde manzana */
            background: #8DC63F;
        }

        .color-swatch-circle.color-swatch-circle[class~="284-brote-verde"] {
            /* 284 Brote verde */
            background: #2E8B3E;
        }

        .color-swatch-circle.color-swatch-circle[class~="291---green-empire"] {
            /* 291 - Green Empire */
            background: #2E8B3E;
        }

        .color-swatch-circle.color-swatch-circle[class~="292-frozen-green"] {
            /* 292 Frozen Green */
            background: #2E8B3E;
        }

        .color-swatch-circle.color-swatch-circle[class~="294-yellow-green"] {
            /* 294 Yellow green */
            background: linear-gradient(135deg, #F5D000 0% 50%, #2E8B3E 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="300-amarillo"] {
            /* 300 Amarillo */
            background: #F5D000;
        }

        .color-swatch-circle.color-swatch-circle[class~="300-ash"] {
            /* 300-Ash */
            background: #B2B2AD;
        }

        .color-swatch-circle.color-swatch-circle[class~="301-amarillo"] {
            /* 301 Amarillo */
            background: #F5D000;
        }

        .color-swatch-circle.color-swatch-circle[class~="301-orange"] {
            /* 301 Orange */
            background: #F57C00;
        }

        .color-swatch-circle.color-swatch-circle[class~="305-gold"] {
            /* 305 Gold */
            background: #C9A227;
        }

        .color-swatch-circle.color-swatch-circle[class~="309-agua-marina"] {
            /* 309 Agua Marina */
            background: linear-gradient(135deg, #7FD8C8 0% 50%, #1B2A4A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="309-negro-profundo"] {
            /* 309 Negro profundo */
            background: #111111;
        }

        .color-swatch-circle.color-swatch-circle[class~="30a---iron"] {
            /* 30A - Iron */
            background: #5A5E63;
        }

        .color-swatch-circle.color-swatch-circle[class~="31-azul-fresa"] {
            /* 31 azul fresa */
            background: linear-gradient(135deg, #1F5FBF 0% 50%, #E8394A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="311-marino"] {
            /* 311 Marino */
            background: #1B2A4A;
        }

        .color-swatch-circle.color-swatch-circle[class~="312-negro"] {
            /* 312 Negro */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="318-azul-marino"] {
            /* 318 Azul marino */
            background: #1B2A4A;
        }

        .color-swatch-circle.color-swatch-circle[class~="319-french-marino"] {
            /* 319-French marino */
            background: #1B2A4A;
        }

        .color-swatch-circle.color-swatch-circle[class~="32-verde-manzana"] {
            /* 32 Verde Manzana */
            background: #8DC63F;
        }

        .color-swatch-circle.color-swatch-circle[class~="321-aqua"] {
            /* 321-Aqua */
            background: #7FD8C8;
        }

        .color-swatch-circle.color-swatch-circle[class~="33-piedra"] {
            /* 33 Piedra */
            background: #A89F91;
        }

        .color-swatch-circle.color-swatch-circle[class~="34-buganvilla"] {
            /* 34 buganvilla */
            background: #C2187A;
        }

        .color-swatch-circle.color-swatch-circle[class~="341-gris-franela"] {
            /* 341 Gris Franela */
            background: #8C8C8C;
        }

        .color-swatch-circle.color-swatch-circle[class~="348---antracita-mezcla"] {
            /* 348 - Antracita mezcla */
            background: #383E42;
        }

        .color-swatch-circle.color-swatch-circle[class~="350-gris-mezcla"] {
            /* 350-Gris mezcla */
            background: #9A9A9A;
        }

        .color-swatch-circle.color-swatch-circle[class~="360---gris-mezcla"] {
            /* 360 - Gris Mezcla */
            background: #9A9A9A;
        }

        .color-swatch-circle.color-swatch-circle[class~="365-grafito"] {
            /* 365 Grafito */
            background: #41454B;
        }

        .color-swatch-circle.color-swatch-circle[class~="37-rosa-magenta"] {
            /* 37 Rosa Magenta */
            background: linear-gradient(135deg, #F4A6C1 0% 50%, #E0218A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="373---antracita-oscuro"] {
            /* 373 - Antracita Oscuro */
            background: #24282B;
        }

        .color-swatch-circle.color-swatch-circle[class~="381-gris-ratón"],
        .color-swatch-circle.color-swatch-circle[class~="381-gris-raton"] {
            /* 381-Gris ratón */
            background: #8C8C8C;
        }

        .color-swatch-circle.color-swatch-circle[class~="384-gris-oscuro"] {
            /* 384 Gris oscuro */
            background: #4D4D4D;
        }

        .color-swatch-circle.color-swatch-circle[class~="385-grafito"] {
            /* 385 Grafito */
            background: #41454B;
        }

        .color-swatch-circle.color-swatch-circle[class~="39-azul-oceano"] {
            /* 39 azul oceano */
            background: linear-gradient(135deg, #1F5FBF 0% 50%, #1C5A8A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="398-chocolate"] {
            /* 398 Chocolate */
            background: #4B2E1E;
        }

        .color-swatch-circle.color-swatch-circle[class~="40-fucsia"] {
            /* 40 Fucsia */
            background: #E0218A;
        }

        .color-swatch-circle.color-swatch-circle[class~="400-rojo"] {
            /* 400 Rojo */
            background: #D32F2F;
        }

        .color-swatch-circle.color-swatch-circle[class~="400-naranja"] {
            /* 400-Naranja */
            background: #F57C00;
        }

        .color-swatch-circle.color-swatch-circle[class~="403-wine"] {
            /* 403 Wine */
            background: #6D1A2A;
        }

        .color-swatch-circle.color-swatch-circle[class~="403-naranja-tostado"] {
            /* 403-Naranja tostado */
            background: linear-gradient(135deg, #F57C00 0% 50%, #A67B5B 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="406-fucsia"] {
            /* 406 Fucsia */
            background: #E0218A;
        }

        .color-swatch-circle.color-swatch-circle[class~="408-medium-orange"] {
            /* 408 Medium orange */
            background: #F57C00;
        }

        .color-swatch-circle.color-swatch-circle[class~="409-peach"] {
            /* 409 Peach */
            background: #FFB38A;
        }

        .color-swatch-circle.color-swatch-circle[class~="410-pale-rose"] {
            /* 410 Pale Rose */
            background: #F9CEDD;
        }

        .color-swatch-circle.color-swatch-circle[class~="4113-araña-gris"],
        .color-swatch-circle.color-swatch-circle[class~="4113-arana-gris"] {
            /* 4113 Araña Gris */
            background: #8C8C8C;
        }

        .color-swatch-circle.color-swatch-circle[class~="4114-militar"] {
            /* 4114 Militar */
            background: #4B5320;
        }

        .color-swatch-circle.color-swatch-circle[class~="4115-berenjenas"] {
            /* 4115 Berenjenas */
            background: #4B2142;
        }

        .color-swatch-circle.color-swatch-circle[class~="414-fresh-coral"] {
            /* 414 Fresh Coral */
            background: #FF7F50;
        }

        .color-swatch-circle.color-swatch-circle[class~="42-gris-oscuro"] {
            /* 42 Gris Oscuro */
            background: #4D4D4D;
        }

        .color-swatch-circle.color-swatch-circle[class~="43-amarillo-claro"] {
            /* 43 amarillo claro */
            background: #FAE573;
        }

        .color-swatch-circle.color-swatch-circle[class~="44-azul-lab"] {
            /* 44 Azul Lab */
            background: #1F5FBF;
        }

        .color-swatch-circle.color-swatch-circle[class~="457-pink-kids-iv"] {
            /* 457 Pink Kids IV */
            background: #F4A6C1;
        }

        .color-swatch-circle.color-swatch-circle[class~="458-denim-kids-iv"] {
            /* 458 DENIM KIDS IV */
            background: #3B5B84;
        }

        .color-swatch-circle.color-swatch-circle[class~="46-plomo-oscuro"] {
            /* 46 Plomo Oscuro */
            background: #484B4E;
        }

        .color-swatch-circle.color-swatch-circle[class~="461-cool-pink-iv"] {
            /* 461 COOL PINK IV */
            background: #F4A6C1;
        }

        .color-swatch-circle.color-swatch-circle[class~="462-cool-denim-iv"] {
            /* 462 COOL DENIM IV */
            background: #3B5B84;
        }

        .color-swatch-circle.color-swatch-circle[class~="465-camo-dino-grey-kids-iv"] {
            /* 465 Camo Dino Grey Kids IV · camuflaje */
            background: linear-gradient(135deg, #4B5320 0 25%, #8A7F5A 25% 50%, #3A3A2A 50% 75%, #6B7A2F 75%);
        }

        .color-swatch-circle.color-swatch-circle[class~="47-gris-arena"] {
            /* 47 Gris Arena */
            background: linear-gradient(135deg, #8C8C8C 0% 50%, #D8C49A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="471s-flowers-black-iv"] {
            /* 471S Flowers Black IV */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="481-rosa-vivos-raso"] {
            /* 481 Rosa vivos raso */
            background: #FF3EA5;
        }

        .color-swatch-circle.color-swatch-circle[class~="489-verde-vivos-raso"] {
            /* 489 Verde vivos raso */
            background: #4CFF00;
        }

        .color-swatch-circle.color-swatch-circle[class~="490-azul-vivos-raso"] {
            /* 490 Azul vivos raso */
            background: #1F5FBF;
        }

        .color-swatch-circle.color-swatch-circle[class~="49a---camouflage"] {
            /* 49A - Camouflage · camuflaje */
            background: linear-gradient(135deg, #4B5320 0 25%, #8A7F5A 25% 50%, #3A3A2A 50% 75%, #6B7A2F 75%);
        }

        .color-swatch-circle.color-swatch-circle[class~="5-celeste"] {
            /* 5 Celeste */
            background: #9AD1F0;
        }

        .color-swatch-circle.color-swatch-circle[class~="500-navy"] {
            /* 500 Navy */
            background: #1B2A4A;
        }

        .color-swatch-circle.color-swatch-circle[class~="501-sky-blue"] {
            /* 501 Sky Blue */
            background: #87CEEB;
        }

        .color-swatch-circle.color-swatch-circle[class~="502-royal-blue"] {
            /* 502 Royal Blue */
            background: #2948D3;
        }

        .color-swatch-circle.color-swatch-circle[class~="505-atoll"] {
            /* 505 Atoll */
            background: #2B8C9E;
        }

        .color-swatch-circle.color-swatch-circle[class~="509-blue-fog"] {
            /* 509 Blue Fog */
            background: #1F5FBF;
        }

        .color-swatch-circle.color-swatch-circle[class~="510-denim-blue"] {
            /* 510 Denim Blue */
            background: linear-gradient(135deg, #3B5B84 0% 50%, #1F5FBF 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="511-purple"] {
            /* 511 Purple */
            background: #6A2C91;
        }

        .color-swatch-circle.color-swatch-circle[class~="512-deep-navy"] {
            /* 512 Deep Navy */
            background: #1B2A4A;
        }

        .color-swatch-circle.color-swatch-circle[class~="5148-corazón-rosa"],
        .color-swatch-circle.color-swatch-circle[class~="5148-corazon-rosa"] {
            /* 5148 corazón rosa */
            background: #F4A6C1;
        }

        .color-swatch-circle.color-swatch-circle[class~="515-turquesa"] {
            /* 515 Turquesa */
            background: #30C5C0;
        }

        .color-swatch-circle.color-swatch-circle[class~="529-azul-royal-/-neón-coral"],
        .color-swatch-circle.color-swatch-circle[class~="529-azul-royal-/-neon-coral"] {
            /* 529 Azul Royal / Neón Coral */
            background: linear-gradient(135deg, #2948D3 0% 50%, #FF6F61 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="53-rosa-fresa"] {
            /* 53 rosa fresa */
            background: linear-gradient(135deg, #F4A6C1 0% 50%, #E8394A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="535-french-marino-/-naranja-fluor"] {
            /* 535 French Marino / Naranja Fluor */
            background: linear-gradient(135deg, #1B2A4A 0% 50%, #FF6A00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="54-mandarina"] {
            /* 54 mandarina */
            background: #FF8C1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="55-marino"] {
            /* 55 Marino */
            background: #1B2A4A;
        }

        .color-swatch-circle.color-swatch-circle[class~="5501-marino/blanco"] {
            /* 5501 Marino/Blanco */
            background: linear-gradient(135deg, #1B2A4A 0% 50%, #FFFFFF 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="555m-filter-white-dot"] {
            /* 555M FILTER WHITE DOT */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="556-filter-black-iii"] {
            /* 556 FILTER BLACK III */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="56-verde-botella"] {
            /* 56 Verde Botella */
            background: #0B4F2C;
        }

        .color-swatch-circle.color-swatch-circle[class~="560-filter-kaki-iii"] {
            /* 560 FILTER KAKI III */
            background: #7A7A52;
        }

        .color-swatch-circle.color-swatch-circle[class~="569-beige-vivos-raso"] {
            /* 569 Beige vivos raso */
            background: #F5F5DC;
        }

        .color-swatch-circle.color-swatch-circle[class~="57-granate"] {
            /* 57 Granate */
            background: #7B1E2B;
        }

        .color-swatch-circle.color-swatch-circle[class~="570-blanco-vivos-raso"] {
            /* 570 Blanco vivos raso */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="5796-granate/amarillo-golden"] {
            /* 5796 Granate/Amarillo Golden */
            background: linear-gradient(135deg, #7B1E2B 0% 33%, #F5D000 33% 67%, #C9A227 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="58-gris-hielo"] {
            /* 58 gris hielo */
            background: #DDE3E6;
        }

        .color-swatch-circle.color-swatch-circle[class~="58-gris-vigoré"],
        .color-swatch-circle.color-swatch-circle[class~="58-gris-vigore"] {
            /* 58 Gris vigoré */
            background: #8C8C8C;
        }

        .color-swatch-circle.color-swatch-circle[class~="59-gris-oscuro"] {
            /* 59 Gris oscuro */
            background: #4D4D4D;
        }

        .color-swatch-circle.color-swatch-circle[class~="60-rojo"] {
            /* 60 Rojo */
            background: #D32F2F;
        }

        .color-swatch-circle.color-swatch-circle[class~="600-kelly-green"] {
            /* 600 Kelly Green */
            background: #4CBB17;
        }

        .color-swatch-circle.color-swatch-circle[class~="6001-rojo/blanco"] {
            /* 6001 Rojo/Blanco */
            background: linear-gradient(135deg, #D32F2F 0% 50%, #FFFFFF 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="601-verde-kaki"] {
            /* 601 Verde kaki */
            background: #7A7A52;
        }

        .color-swatch-circle.color-swatch-circle[class~="601-azul-claro"] {
            /* 601-Azul claro */
            background: #8EC5F0;
        }

        .color-swatch-circle.color-swatch-circle[class~="602-verde-botella"] {
            /* 602 Verde Botella */
            background: #0B4F2C;
        }

        .color-swatch-circle.color-swatch-circle[class~="602m-ecru-bright-black-iv"] {
            /* 602M Ecru Bright Black IV */
            background: linear-gradient(135deg, #EFE6D2 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="603-noche"] {
            /* 603 Noche */
            background: #1C1F2E;
        }

        .color-swatch-circle.color-swatch-circle[class~="603m-black-bright-crystal-iv"] {
            /* 603M Black Bright Crystal IV */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="604-lime"] {
            /* 604 lime */
            background: #A6D608;
        }

        .color-swatch-circle.color-swatch-circle[class~="604m-black-blurred-bright-iv"] {
            /* 604M Black Blurred Bright IV */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="605-óptico-blanco"],
        .color-swatch-circle.color-swatch-circle[class~="605-optico-blanco"] {
            /* 605 Óptico Blanco */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="605m-pale-pink-blurred-bright-iv"] {
            /* 605M Pale Pink Blurred Bright IV */
            background: #F9CEDD;
        }

        .color-swatch-circle.color-swatch-circle[class~="608---sarga-pol.-g-marengo"] {
            /* 608 - SARGA POL. G MARENGO */
            background: #4A4F55;
        }

        .color-swatch-circle.color-swatch-circle[class~="61-azul-navy"] {
            /* 61 Azul Navy */
            background: linear-gradient(135deg, #1F5FBF 0% 50%, #1B2A4A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="612-black-sport-vi"] {
            /* 612 BLACK SPORT VI */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="613-sage"] {
            /* 613 Sage */
            background: #9CAF88;
        }

        .color-swatch-circle.color-swatch-circle[class~="614-kaki-sport-vi"] {
            /* 614 Kaki Sport VI */
            background: #7A7A52;
        }

        .color-swatch-circle.color-swatch-circle[class~="615-red-sport-vi"] {
            /* 615 RED SPORT VI */
            background: #D32F2F;
        }

        .color-swatch-circle.color-swatch-circle[class~="616-green-sport-vi"] {
            /* 616 Green Sport VI */
            background: #2E8B3E;
        }

        .color-swatch-circle.color-swatch-circle[class~="617-pink-sport-vi"] {
            /* 617 Pink Sport VI */
            background: #F4A6C1;
        }

        .color-swatch-circle.color-swatch-circle[class~="62-azul-ultramar"] {
            /* 62 azul ultramar */
            background: #2A3FAE;
        }

        .color-swatch-circle.color-swatch-circle[class~="630-blanco/azul-marino"] {
            /* 630 Blanco/Azul Marino */
            background: linear-gradient(135deg, #FFFFFF 0% 50%, #1B2A4A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="65-azul-petróleo"],
        .color-swatch-circle.color-swatch-circle[class~="65-azul-petroleo"] {
            /* 65 Azul Petróleo */
            background: #1F5560;
        }

        .color-swatch-circle.color-swatch-circle[class~="65-azul-royal"] {
            /* 65 Azul Royal */
            background: #2948D3;
        }

        .color-swatch-circle.color-swatch-circle[class~="661-blanco/frambuesa"] {
            /* 661 Blanco/Frambuesa */
            background: linear-gradient(135deg, #FFFFFF 0% 50%, #C2185B 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="662-blanco/verde"] {
            /* 662 Blanco/Verde */
            background: linear-gradient(135deg, #FFFFFF 0% 50%, #2E8B3E 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="67-burdeos"] {
            /* 67 burdeos */
            background: #6D1A2A;
        }

        .color-swatch-circle.color-swatch-circle[class~="68-berenjena"] {
            /* 68 Berenjena */
            background: #4B2142;
        }

        .color-swatch-circle.color-swatch-circle[class~="68-morado"] {
            /* 68 Morado */
            background: #6A2C91;
        }

        .color-swatch-circle.color-swatch-circle[class~="7-blanco"] {
            /* 7 Blanco */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="700-blanco"] {
            /* 700 blanco */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="700-preformed-black-v"] {
            /* 700 PREFORMED BLACK V */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="701-lila"] {
            /* 701-Lila */
            background: #C8A2C8;
        }

        .color-swatch-circle.color-swatch-circle[class~="704-preformed-grey-v"] {
            /* 704 PREFORMED GREY V */
            background: #8C8C8C;
        }

        .color-swatch-circle.color-swatch-circle[class~="71-azul-cielo"] {
            /* 71 azul cielo */
            background: #9AD1F0;
        }

        .color-swatch-circle.color-swatch-circle[class~="71-purpura"] {
            /* 71 Purpura */
            background: #6A2C91;
        }

        .color-swatch-circle.color-swatch-circle[class~="712-morado-oscuro"] {
            /* 712 Morado oscuro */
            background: #451D5E;
        }

        .color-swatch-circle.color-swatch-circle[class~="72007010-azulina-2-5-años"],
        .color-swatch-circle.color-swatch-circle[class~="72007010-azulina-2-5-anos"] {
            /* 72007010 Azulina 2-5 años */
            background: #3A6FD8;
        }

        .color-swatch-circle.color-swatch-circle[class~="72007012-negro-2-5-años"],
        .color-swatch-circle.color-swatch-circle[class~="72007012-negro-2-5-anos"] {
            /* 72007012 Negro 2-5 años */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="72007015-blanco-2-5-años"],
        .color-swatch-circle.color-swatch-circle[class~="72007015-blanco-2-5-anos"] {
            /* 72007015 Blanco 2-5 años */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="72007032-negro-6-10-años"],
        .color-swatch-circle.color-swatch-circle[class~="72007032-negro-6-10-anos"] {
            /* 72007032 Negro 6-10 años */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="72007033-blanco-6-10-años"],
        .color-swatch-circle.color-swatch-circle[class~="72007033-blanco-6-10-anos"] {
            /* 72007033 Blanco 6-10 años */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="72007036-azul-marino-6-10-años"],
        .color-swatch-circle.color-swatch-circle[class~="72007036-azul-marino-6-10-anos"] {
            /* 72007036 Azul marino 6-10 años */
            background: #1B2A4A;
        }

        .color-swatch-circle.color-swatch-circle[class~="72007039-rosa-6-10-años"],
        .color-swatch-circle.color-swatch-circle[class~="72007039-rosa-6-10-anos"] {
            /* 72007039 Rosa 6-10 años */
            background: #F4A6C1;
        }

        .color-swatch-circle.color-swatch-circle[class~="72007040-azul-puntillos"] {
            /* 72007040 Azul puntillos */
            background: #1F5FBF;
        }

        .color-swatch-circle.color-swatch-circle[class~="72007041-ffp2-r-gris"] {
            /* 72007041 FFP2-R Gris */
            background: #8C8C8C;
        }

        .color-swatch-circle.color-swatch-circle[class~="72007041-gris-p"] {
            /* 72007041 Gris P */
            background: #8C8C8C;
        }

        .color-swatch-circle.color-swatch-circle[class~="72007065-ffp2-r-verde"] {
            /* 72007065 FFP2-R VERDE */
            background: #2E8B3E;
        }

        .color-swatch-circle.color-swatch-circle[class~="72007065-verde"] {
            /* 72007065 Verde */
            background: #2E8B3E;
        }

        .color-swatch-circle.color-swatch-circle[class~="72007066-ffp2-r-negra"] {
            /* 72007066 FFP2-R Negra */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="72007066-negra"] {
            /* 72007066 Negra */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="72007067-camuflaje"] {
            /* 72007067 Camuflaje · camuflaje */
            background: linear-gradient(135deg, #4B5320 0 25%, #8A7F5A 25% 50%, #3A3A2A 50% 75%, #6B7A2F 75%);
        }

        .color-swatch-circle.color-swatch-circle[class~="72007067-ffp2-r-camuflaje"] {
            /* 72007067 FFP2-R Camuflaje · camuflaje */
            background: linear-gradient(135deg, #4B5320 0 25%, #8A7F5A 25% 50%, #3A3A2A 50% 75%, #6B7A2F 75%);
        }

        .color-swatch-circle.color-swatch-circle[class~="72007068-azul-marino"] {
            /* 72007068 Azul Marino */
            background: #1B2A4A;
        }

        .color-swatch-circle.color-swatch-circle[class~="72007068-ffp2-r-azul-marino"] {
            /* 72007068 FFP2-R Azul Marino */
            background: #1B2A4A;
        }

        .color-swatch-circle.color-swatch-circle[class~="72007113-ffp2-r-azul-marino-liso"] {
            /* 72007113 FFP2-R Azul Marino Liso */
            background: #1B2A4A;
        }

        .color-swatch-circle.color-swatch-circle[class~="72007113-ffp2-r-blanco-liso"] {
            /* 72007113 FFP2-R Blanco Liso */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="72007113-ffp2-r-burdeos"] {
            /* 72007113 FFP2-R Burdeos */
            background: #6D1A2A;
        }

        .color-swatch-circle.color-swatch-circle[class~="72007113-ffp2-r-gris-liso"] {
            /* 72007113 FFP2-R Gris Liso */
            background: #8C8C8C;
        }

        .color-swatch-circle.color-swatch-circle[class~="72007113-ffp2-r-negro-liso"] {
            /* 72007113 FFP2-R Negro Liso */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="72007113-ffp2-r-verde"] {
            /* 72007113 FFP2-R Verde */
            background: #2E8B3E;
        }

        .color-swatch-circle.color-swatch-circle[class~="794-azul---blanco"] {
            /* 794 azul - blanco */
            background: linear-gradient(135deg, #1F5FBF 0% 50%, #FFFFFF 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="805-tejano-grueso-lavado"] {
            /* 805 Tejano grueso lavado */
            background: #3B5B84;
        }

        .color-swatch-circle.color-swatch-circle[class~="807-gris-claro"] {
            /* 807 Gris Claro */
            background: #C8C8C8;
        }

        .color-swatch-circle.color-swatch-circle[class~="808-gris-oscuro"] {
            /* 808 Gris Oscuro */
            background: #4D4D4D;
        }

        .color-swatch-circle.color-swatch-circle[class~="809-azul-marino"] {
            /* 809 Azul Marino */
            background: #1B2A4A;
        }

        .color-swatch-circle.color-swatch-circle[class~="827-tejano-azul"] {
            /* 827 Tejano azul */
            background: linear-gradient(135deg, #3B5B84 0% 50%, #1F5FBF 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="828-tejano-negro"] {
            /* 828 Tejano negro */
            background: linear-gradient(135deg, #3B5B84 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="835-tejano-persia"] {
            /* 835 Tejano Persia */
            background: #3B5B84;
        }

        .color-swatch-circle.color-swatch-circle[class~="844-gris-vivos-raso"] {
            /* 844 Gris vivos raso */
            background: #8C8C8C;
        }

        .color-swatch-circle.color-swatch-circle[class~="859-lila---blanco"] {
            /* 859 Lila - blanco */
            background: linear-gradient(135deg, #C8A2C8 0% 50%, #FFFFFF 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="86-azul-denim"] {
            /* 86 Azul Denim */
            background: linear-gradient(135deg, #1F5FBF 0% 50%, #3B5B84 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="869-carbogrey/black"] {
            /* 869 CarboGrey/Black */
            background: linear-gradient(135deg, #45494E 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="870-army/dark-army"] {
            /* 870 Army/Dark Army */
            background: linear-gradient(135deg, #4B5320 0% 50%, #313615 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="873-verde--blanco"] {
            /* 873 verde -blanco */
            background: linear-gradient(135deg, #2E8B3E 0% 50%, #FFFFFF 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="904-agua-marina-vigoré"],
        .color-swatch-circle.color-swatch-circle[class~="904-agua-marina-vigore"] {
            /* 904 Agua marina vigoré */
            background: linear-gradient(135deg, #7FD8C8 0% 50%, #1B2A4A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="904-blanco-/-azul-marino"] {
            /* 904 Blanco / Azul Marino */
            background: linear-gradient(135deg, #FFFFFF 0% 50%, #1B2A4A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="907-arena-vigoré"],
        .color-swatch-circle.color-swatch-circle[class~="907-arena-vigore"] {
            /* 907 Arena vigoré */
            background: #D8C49A;
        }

        .color-swatch-circle.color-swatch-circle[class~="908-rojo-/-blanco"] {
            /* 908 Rojo / Blanco */
            background: linear-gradient(135deg, #D32F2F 0% 50%, #FFFFFF 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="912-french-marino-/-blanco"] {
            /* 912 French Marino / Blanco */
            background: linear-gradient(135deg, #1B2A4A 0% 50%, #FFFFFF 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="913-azul-royal-/-blanco"] {
            /* 913 Azul royal / Blanco */
            background: linear-gradient(135deg, #2948D3 0% 50%, #FFFFFF 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="930-blanco-/-aqua"] {
            /* 930 Blanco / Aqua */
            background: linear-gradient(135deg, #FFFFFF 0% 50%, #7FD8C8 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="931-negro-/-tilo"] {
            /* 931 Negro / Tilo */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #B5C96A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="932-gris-mezcla-/-naranja"] {
            /* 932 Gris Mezcla / Naranja */
            background: linear-gradient(135deg, #9A9A9A 0% 50%, #F57C00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="935-negro-/-blanco"] {
            /* 935 Negro / Blanco */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #FFFFFF 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="946-verde-bosque-/-blanco"] {
            /* 946 Verde Bosque / Blanco */
            background: linear-gradient(135deg, #1F4D2B 0% 50%, #FFFFFF 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="98-verde-menta"] {
            /* 98 verde menta */
            background: #98E0C0;
        }

        .color-swatch-circle.color-swatch-circle[class~="9801-verdementa/blanco"] {
            /* 9801 VerdeMenta/Blanco */
            background: linear-gradient(135deg, #98E0C0 0% 50%, #FFFFFF 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="988-uva"] {
            /* 988 Uva */
            background: #5D2E6E;
        }

        .color-swatch-circle.color-swatch-circle[class~="99-azul-eléctico"],
        .color-swatch-circle.color-swatch-circle[class~="99-azul-electico"] {
            /* 99 Azul Eléctico */
            background: #1F5FBF;
        }

        .color-swatch-circle.color-swatch-circle[class~="99-azul-electrico"] {
            /* 99 AZUL ELECTRICO */
            background: #2C75FF;
        }

        .color-swatch-circle.color-swatch-circle[class~="agua-/-blanco"] {
            /* Agua / Blanco */
            background: linear-gradient(135deg, #7FD8C8 0% 50%, #FFFFFF 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="agua-marina"] {
            /* Agua Marina */
            background: linear-gradient(135deg, #7FD8C8 0% 50%, #1B2A4A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="agua-marina/-143"] {
            /* Agua marina/ 143 */
            background: linear-gradient(135deg, #7FD8C8 0% 25%, #1B2A4A 25% 50%, #7FD8C8 50% 75%, #1B2A4A 75% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="aguamarina"] {
            /* Aguamarina */
            background: #7FD8C8;
        }

        .color-swatch-circle.color-swatch-circle[class~="aguamarina."] {
            /* Aguamarina. */
            background: #7FD8C8;
        }

        .color-swatch-circle.color-swatch-circle[class~="albero"] {
            /* Albero */
            background: #D9A441;
        }

        .color-swatch-circle.color-swatch-circle[class~="albero/-130"] {
            /* Albero/ 130 */
            background: #D9A441;
        }

        .color-swatch-circle.color-swatch-circle[class~="albero/128"] {
            /* Albero/128 */
            background: #D9A441;
        }

        .color-swatch-circle.color-swatch-circle[class~="alcachofa"] {
            /* ALCACHOFA */
            background: #8F9779;
        }

        .color-swatch-circle.color-swatch-circle[class~="amarillo"] {
            /* Amarillo */
            background: #F5D000;
        }

        .color-swatch-circle.color-swatch-circle[class~="amarillo-a.v-+-blanco"] {
            /* Amarillo A.V + Blanco */
            background: linear-gradient(135deg, #E6FF00 0% 50%, #FFFFFF 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="amarillo-a.v-+-negro"] {
            /* Amarillo A.V + Negro */
            background: linear-gradient(135deg, #E6FF00 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="amarillo-a.v."] {
            /* Amarillo A.V. */
            background: #E6FF00;
        }

        .color-swatch-circle.color-swatch-circle[class~="amarillo-a.v.-+-azul-marino"] {
            /* Amarillo A.V. + Azul marino */
            background: linear-gradient(135deg, #E6FF00 0% 50%, #1B2A4A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="amarillo-a.v.-+-azulina"] {
            /* Amarillo A.V. + Azulina */
            background: linear-gradient(135deg, #E6FF00 0% 50%, #3A6FD8 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="amarillo-a.v.-+-gris"] {
            /* Amarillo A.V. + Gris */
            background: linear-gradient(135deg, #E6FF00 0% 50%, #8C8C8C 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="amarillo-a.v.-+-naranja-a.v."] {
            /* Amarillo A.V. + Naranja A.V. */
            background: linear-gradient(135deg, #E6FF00 0% 50%, #FF6A00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="amarillo-a.v.-+-rojo"] {
            /* Amarillo A.V. + Rojo */
            background: linear-gradient(135deg, #E6FF00 0% 50%, #D32F2F 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="amarillo-a.v.-+-verde"] {
            /* Amarillo A.V. + Verde */
            background: linear-gradient(135deg, #E6FF00 0% 50%, #2E8B3E 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="amarillo-a.v.-+-verde-oscuro"] {
            /* Amarillo A.V. + Verde oscuro */
            background: linear-gradient(135deg, #E6FF00 0% 50%, #1F4D2B 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="amarillo-a.v./gris-oscuro"] {
            /* Amarillo A.V./Gris oscuro */
            background: linear-gradient(135deg, #E6FF00 0% 50%, #4D4D4D 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="amarillo-a.v/negro"] {
            /* Amarillo A.V/Negro */
            background: linear-gradient(135deg, #E6FF00 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="amarillo-a.v/rojo"] {
            /* Amarillo A.V/Rojo */
            background: linear-gradient(135deg, #E6FF00 0% 50%, #D32F2F 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="amarillo-av"] {
            /* Amarillo AV */
            background: #E6FF00;
        }

        .color-swatch-circle.color-swatch-circle[class~="amarillo-av-/-marino"] {
            /* Amarillo AV / Marino */
            background: linear-gradient(135deg, #E6FF00 0% 50%, #1B2A4A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="amarillo-av/-b3795"] {
            /* Amarillo Av/ B3795 */
            background: #E6FF00;
        }

        .color-swatch-circle.color-swatch-circle[class~="amarillo-av/-c3933"] {
            /* Amarillo AV/ C3933 */
            background: #E6FF00;
        }

        .color-swatch-circle.color-swatch-circle[class~="amarillo-av/-gris-oscuro-c2705"] {
            /* Amarillo AV/ Gris Oscuro C2705 */
            background: linear-gradient(135deg, #E6FF00 0% 50%, #4D4D4D 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="amarillo-av/-gris-oscuro-c2715"] {
            /* Amarillo AV/ Gris Oscuro C2715 */
            background: linear-gradient(135deg, #E6FF00 0% 50%, #4D4D4D 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="amarillo-av/-gris-oscuro-c9241"] {
            /* Amarillo AV/ Gris Oscuro C9241 */
            background: linear-gradient(135deg, #E6FF00 0% 50%, #4D4D4D 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="amarillo-av/-gris-oscuro-s9201"] {
            /* Amarillo AV/ Gris Oscuro S9201 */
            background: linear-gradient(135deg, #E6FF00 0% 50%, #4D4D4D 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="amarillo-av/-gris-oscuro-s9211"] {
            /* Amarillo AV/ Gris oscuro S9211 */
            background: linear-gradient(135deg, #E6FF00 0% 50%, #4D4D4D 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="amarillo-av/-gris-oscuro-s9231"] {
            /* Amarillo AV/ Gris Oscuro S9231 */
            background: linear-gradient(135deg, #E6FF00 0% 50%, #4D4D4D 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="amarillo-av/-gris-oscuro-s9261"] {
            /* Amarillo Av/ Gris Oscuro S9261 */
            background: linear-gradient(135deg, #E6FF00 0% 50%, #4D4D4D 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="amarillo-av/-naranja-av"] {
            /* Amarillo AV/ Naranja AV */
            background: linear-gradient(135deg, #E6FF00 0% 50%, #FF6A00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="amarillo-av/-negro"] {
            /* Amarillo AV/ Negro */
            background: linear-gradient(135deg, #E6FF00 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="amarillo-av/-verde-oscuro"] {
            /* Amarillo Av/ Verde oscuro */
            background: linear-gradient(135deg, #E6FF00 0% 50%, #1F4D2B 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="amarillo-claro"] {
            /* Amarillo claro */
            background: #FAE573;
        }

        .color-swatch-circle.color-swatch-circle[class~="amarillo-claro/333"] {
            /* Amarillo Claro/333 */
            background: #FAE573;
        }

        .color-swatch-circle.color-swatch-circle[class~="amarillo-claro/589"] {
            /* Amarillo Claro/589 */
            background: #FAE573;
        }

        .color-swatch-circle.color-swatch-circle[class~="amarillo-curry"] {
            /* AMARILLO CURRY */
            background: #F5D000;
        }

        .color-swatch-circle.color-swatch-circle[class~="amarillo-fluor"] {
            /* Amarillo fluor */
            background: #E6FF00;
        }

        .color-swatch-circle.color-swatch-circle[class~="amarillo/-659"] {
            /* Amarillo/ 659 */
            background: #F5D000;
        }

        .color-swatch-circle.color-swatch-circle[class~="amarillo/-b6930"] {
            /* Amarillo/ B6930 */
            background: #F5D000;
        }

        .color-swatch-circle.color-swatch-circle[class~="amarillo/negro"] {
            /* Amarillo/Negro */
            background: linear-gradient(135deg, #F5D000 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="angora"] {
            /* angora */
            background: #F2EEE6;
        }

        .color-swatch-circle.color-swatch-circle[class~="antracita"] {
            /* Antracita */
            background: #383E42;
        }

        .color-swatch-circle.color-swatch-circle[class~="aq-(aqua)"] {
            /* AQ (aqua) */
            background: #7FD8C8;
        }

        .color-swatch-circle.color-swatch-circle[class~="arena"] {
            /* Arena */
            background: #D8C49A;
        }

        .color-swatch-circle.color-swatch-circle[class~="arena-/142"] {
            /* Arena /142 */
            background: #D8C49A;
        }

        .color-swatch-circle.color-swatch-circle[class~="arena-vigore"] {
            /* Arena Vigore */
            background: #D8C49A;
        }

        .color-swatch-circle.color-swatch-circle[class~="arena."] {
            /* Arena. */
            background: #D8C49A;
        }

        .color-swatch-circle.color-swatch-circle[class~="arena/-205900"] {
            /* Arena/ 205900 */
            background: #D8C49A;
        }

        .color-swatch-circle.color-swatch-circle[class~="arena/-778900"] {
            /* Arena/ 778900 */
            background: #D8C49A;
        }

        .color-swatch-circle.color-swatch-circle[class~="arena/-963800"] {
            /* Arena/ 963800 */
            background: #D8C49A;
        }

        .color-swatch-circle.color-swatch-circle[class~="arena/-963900"] {
            /* Arena/ 963900 */
            background: #D8C49A;
        }

        .color-swatch-circle.color-swatch-circle[class~="arena/gris"] {
            /* Arena/Gris */
            background: linear-gradient(135deg, #D8C49A 0% 50%, #8C8C8C 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="artic"] {
            /* Artic */
            background: #D8EEF5;
        }

        .color-swatch-circle.color-swatch-circle[class~="avellana"] {
            /* AVELLANA */
            background: #A0785A;
        }

        .color-swatch-circle.color-swatch-circle[class~="azafata"] {
            /* Azafata */
            background: #2A4F8F;
        }

        .color-swatch-circle.color-swatch-circle[class~="azafata/-b6850"] {
            /* Azafata/ B6850 */
            background: #2A4F8F;
        }

        .color-swatch-circle.color-swatch-circle[class~="azafata/-b6920"] {
            /* Azafata/ B6920 */
            background: #2A4F8F;
        }

        .color-swatch-circle.color-swatch-circle[class~="azafata/celeste"] {
            /* azafata/celeste */
            background: linear-gradient(135deg, #2A4F8F 0% 50%, #9AD1F0 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="azafata/fucsia"] {
            /* azafata/fucsia */
            background: linear-gradient(135deg, #2A4F8F 0% 50%, #E0218A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="azafata/gris"] {
            /* Azafata/Gris */
            background: linear-gradient(135deg, #2A4F8F 0% 50%, #8C8C8C 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="azafata/marino"] {
            /* Azafata/Marino */
            background: linear-gradient(135deg, #2A4F8F 0% 50%, #1B2A4A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="azafata/negro-wf2617"] {
            /* Azafata/Negro WF2617 */
            background: linear-gradient(135deg, #2A4F8F 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="azafata/negro-wf2620"] {
            /* Azafata/Negro WF2620 */
            background: linear-gradient(135deg, #2A4F8F 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="azafata/negro-wf2650"] {
            /* Azafata/Negro WF2650 */
            background: linear-gradient(135deg, #2A4F8F 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="azafata/rojo"] {
            /* Azafata/rojo */
            background: linear-gradient(135deg, #2A4F8F 0% 50%, #D32F2F 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="azul"] {
            /* Azul */
            background: #1F5FBF;
        }

        .color-swatch-circle.color-swatch-circle[class~="azul-(poliéster)"],
        .color-swatch-circle.color-swatch-circle[class~="azul-(poliester)"] {
            /* Azul (Poliéster) */
            background: #1F5FBF;
        }

        .color-swatch-circle.color-swatch-circle[class~="azul-/-8262"] {
            /* Azul / 8262 */
            background: #1F5FBF;
        }

        .color-swatch-circle.color-swatch-circle[class~="azul-/-gris-oscuro"] {
            /* Azul / Gris oscuro */
            background: linear-gradient(135deg, #1F5FBF 0% 50%, #4D4D4D 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="azul-azafata"] {
            /* Azul azafata */
            background: #2A4F8F;
        }

        .color-swatch-circle.color-swatch-circle[class~="azul-band.-italia"] {
            /* Azul Band. Italia */
            background: #1F5FBF;
        }

        .color-swatch-circle.color-swatch-circle[class~="azul-camuflaje"] {
            /* Azul Camuflaje · camuflaje */
            background: linear-gradient(135deg, #4B5320 0 25%, #8A7F5A 25% 50%, #3A3A2A 50% 75%, #6B7A2F 75%);
        }

        .color-swatch-circle.color-swatch-circle[class~="azul-caribe"] {
            /* Azul Caribe */
            background: linear-gradient(135deg, #1F5FBF 0% 50%, #1FB5C9 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="azul-cc1985b-31"] {
            /* Azul CC1985B 31 */
            background: #1F5FBF;
        }

        .color-swatch-circle.color-swatch-circle[class~="azul-celeste"] {
            /* Azul celeste */
            background: #9AD1F0;
        }

        .color-swatch-circle.color-swatch-circle[class~="azul-claro-/-negro"] {
            /* Azul Claro / Negro */
            background: linear-gradient(135deg, #8EC5F0 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="azul-cobal/-659"] {
            /* Azul Cobal/ 659 */
            background: linear-gradient(135deg, #1F5FBF 0% 50%, #0047AB 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="azul-denim"] {
            /* Azul denim */
            background: linear-gradient(135deg, #1F5FBF 0% 50%, #3B5B84 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="azul-denim-/-marrón"],
        .color-swatch-circle.color-swatch-circle[class~="azul-denim-/-marron"] {
            /* Azul Denim / Marrón */
            background: linear-gradient(135deg, #1F5FBF 0% 33%, #3B5B84 33% 67%, #6B4226 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="azul-denim/-6430"] {
            /* Azul denim/ 6430 */
            background: linear-gradient(135deg, #1F5FBF 0% 50%, #3B5B84 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="azul-ducados"] {
            /* Azul Ducados */
            background: #1F5FBF;
        }

        .color-swatch-circle.color-swatch-circle[class~="azul-electrico"] {
            /* AZUL ELECTRICO */
            background: #2C75FF;
        }

        .color-swatch-circle.color-swatch-circle[class~="azul-eléctrico/blanco"],
        .color-swatch-circle.color-swatch-circle[class~="azul-electrico/blanco"] {
            /* Azul eléctrico/blanco */
            background: linear-gradient(135deg, #2C75FF 0% 50%, #FFFFFF 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="azul-grisaceo/-159800"] {
            /* Azul Grisaceo/ 159800 */
            background: linear-gradient(135deg, #1F5FBF 0% 50%, #9A9A9A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="azul-índigo-/-negro"],
        .color-swatch-circle.color-swatch-circle[class~="azul-indigo-/-negro"] {
            /* Azul índigo / negro */
            background: linear-gradient(135deg, #1F5FBF 0% 33%, #3F3F8F 33% 67%, #1A1A1A 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="azul-luz-de-luna"] {
            /* azul luz de luna */
            background: #1F5FBF;
        }

        .color-swatch-circle.color-swatch-circle[class~="azul-marino"] {
            /* Azul marino */
            background: #1B2A4A;
        }

        .color-swatch-circle.color-swatch-circle[class~="azul-marino-/-negro"] {
            /* Azul marino / Negro */
            background: linear-gradient(135deg, #1B2A4A 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="azul-marino-oscuro"] {
            /* Azul marino oscuro */
            background: #1B2A4A;
        }

        .color-swatch-circle.color-swatch-circle[class~="azul-marino/amarillo-fluor"] {
            /* AZUL MARINO/AMARILLO FLUOR */
            background: linear-gradient(135deg, #1B2A4A 0% 50%, #E6FF00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="azul-marino/azulina"] {
            /* Azul Marino/Azulina */
            background: linear-gradient(135deg, #1B2A4A 0% 50%, #3A6FD8 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="azul-marino/naranja-flúor"],
        .color-swatch-circle.color-swatch-circle[class~="azul-marino/naranja-fluor"] {
            /* AZUL MARINO/NARANJA FLÚOR */
            background: linear-gradient(135deg, #1B2A4A 0% 50%, #FF6A00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="azul-marino/verde-flúor"],
        .color-swatch-circle.color-swatch-circle[class~="azul-marino/verde-fluor"] {
            /* Azul Marino/Verde flúor */
            background: linear-gradient(135deg, #1B2A4A 0% 50%, #4CFF00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="azul-navy/amarillo-fluor"] {
            /* AZUL NAVY/AMARILLO FLUOR */
            background: linear-gradient(135deg, #1F5FBF 0% 33%, #1B2A4A 33% 67%, #E6FF00 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="azul-navy/naranja-fluor"] {
            /* AZUL NAVY/NARANJA FLUOR */
            background: linear-gradient(135deg, #1F5FBF 0% 33%, #1B2A4A 33% 67%, #FF6A00 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="azul-navy/negro"] {
            /* AZUL NAVY/NEGRO */
            background: linear-gradient(135deg, #1F5FBF 0% 33%, #1B2A4A 33% 67%, #1A1A1A 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="azul-oscuro"] {
            /* Azul oscuro */
            background: #1E3A6E;
        }

        .color-swatch-circle.color-swatch-circle[class~="azul-oscuro-/-negro"] {
            /* Azul oscuro / negro */
            background: linear-gradient(135deg, #1E3A6E 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="azul-petroleo"] {
            /* Azul petroleo */
            background: #1F5560;
        }

        .color-swatch-circle.color-swatch-circle[class~="azul-real"] {
            /* Azul Real */
            background: #1F5FBF;
        }

        .color-swatch-circle.color-swatch-circle[class~="azul-real/marino"] {
            /* Azul real/Marino */
            background: linear-gradient(135deg, #1F5FBF 0% 50%, #1B2A4A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="azul-royal"] {
            /* Azul royal */
            background: #2948D3;
        }

        .color-swatch-circle.color-swatch-circle[class~="azul-royal/blanco"] {
            /* AZUL ROYAL/BLANCO */
            background: linear-gradient(135deg, #2948D3 0% 50%, #FFFFFF 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="azul-royal/neon-coral"] {
            /* AZUL ROYAL/NEON CORAL */
            background: linear-gradient(135deg, #2948D3 0% 50%, #FF6F61 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="azul-tejano"] {
            /* Azul tejano */
            background: #3B5B84;
        }

        .color-swatch-circle.color-swatch-circle[class~="azul-tormenta"] {
            /* AZUL TORMENTA */
            background: #1F5FBF;
        }

        .color-swatch-circle.color-swatch-circle[class~="azul-zen"] {
            /* Azul zen */
            background: #1F5FBF;
        }

        .color-swatch-circle.color-swatch-circle[class~="azul+celeste"] {
            /* Azul+Celeste */
            background: linear-gradient(135deg, #1F5FBF 0% 50%, #9AD1F0 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="azul--dance"] {
            /* Azul- Dance */
            background: #1F5FBF;
        }

        .color-swatch-circle.color-swatch-circle[class~="azul/-dance-plus"] {
            /* Azul/ Dance Plus */
            background: #1F5FBF;
        }

        .color-swatch-circle.color-swatch-circle[class~="azul/-gris"] {
            /* Azul/ Gris */
            background: linear-gradient(135deg, #1F5FBF 0% 50%, #8C8C8C 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="azul/-gris."] {
            /* Azul/ Gris. */
            background: linear-gradient(135deg, #1F5FBF 0% 50%, #8C8C8C 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="azul/-siena-t"] {
            /* Azul/ Siena t */
            background: linear-gradient(135deg, #1F5FBF 0% 50%, #A0522D 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="azul/blanco"] {
            /* Azul/Blanco */
            background: linear-gradient(135deg, #1F5FBF 0% 50%, #FFFFFF 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="azul/fucsia"] {
            /* Azul/Fucsia */
            background: linear-gradient(135deg, #1F5FBF 0% 50%, #E0218A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="azul/marino"] {
            /* Azul/Marino */
            background: linear-gradient(135deg, #1F5FBF 0% 50%, #1B2A4A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="azul/negro"] {
            /* Azul/Negro */
            background: linear-gradient(135deg, #1F5FBF 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="azulina"] {
            /* Azulina */
            background: #3A6FD8;
        }

        .color-swatch-circle.color-swatch-circle[class~="azulina-/-naranja-a.v"] {
            /* Azulina / Naranja A.V */
            background: linear-gradient(135deg, #3A6FD8 0% 50%, #FF6A00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="azulina-vigore"] {
            /* Azulina Vigore */
            background: #3A6FD8;
        }

        .color-swatch-circle.color-swatch-circle[class~="azulina/-103"] {
            /* Azulina/ 103 */
            background: #3A6FD8;
        }

        .color-swatch-circle.color-swatch-circle[class~="azulina/-b6851"] {
            /* Azulina/ B6851 */
            background: #3A6FD8;
        }

        .color-swatch-circle.color-swatch-circle[class~="azulina/-b6910"] {
            /* Azulina/ B6910 */
            background: #3A6FD8;
        }

        .color-swatch-circle.color-swatch-circle[class~="azulina/333"] {
            /* Azulina/333 */
            background: #3A6FD8;
        }

        .color-swatch-circle.color-swatch-circle[class~="azulina/589"] {
            /* Azulina/589 */
            background: #3A6FD8;
        }

        .color-swatch-circle.color-swatch-circle[class~="azulina/amarillo"] {
            /* Azulina/Amarillo */
            background: linear-gradient(135deg, #3A6FD8 0% 50%, #F5D000 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="azulina/amarillo-a.v"] {
            /* Azulina/Amarillo A.V */
            background: linear-gradient(135deg, #3A6FD8 0% 50%, #E6FF00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="azulina/amarillo-fluor"] {
            /* AZULINA/AMARILLO FLUOR */
            background: linear-gradient(135deg, #3A6FD8 0% 50%, #E6FF00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="azulina/gris"] {
            /* Azulina/Gris */
            background: linear-gradient(135deg, #3A6FD8 0% 50%, #8C8C8C 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="azulina/gris-claro"] {
            /* azulina/gris claro */
            background: linear-gradient(135deg, #3A6FD8 0% 50%, #C8C8C8 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="azulina/gris-claro/marino"] {
            /* Azulina/Gris claro/Marino */
            background: linear-gradient(135deg, #3A6FD8 0% 33%, #C8C8C8 33% 67%, #1B2A4A 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="azulina/marino"] {
            /* Azulina/Marino */
            background: linear-gradient(135deg, #3A6FD8 0% 50%, #1B2A4A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="azulina/negro"] {
            /* Azulina/Negro */
            background: linear-gradient(135deg, #3A6FD8 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="azulina/rojo"] {
            /* Azulina/Rojo */
            background: linear-gradient(135deg, #3A6FD8 0% 50%, #D32F2F 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="azulina/verde"] {
            /* Azulina/Verde */
            background: linear-gradient(135deg, #3A6FD8 0% 50%, #2E8B3E 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="beige"] {
            /* Beige */
            background: #F5F5DC;
        }

        .color-swatch-circle.color-swatch-circle[class~="beige-/-449700"] {
            /* Beige / 449700 */
            background: #F5F5DC;
        }

        .color-swatch-circle.color-swatch-circle[class~="beige-/-marron"] {
            /* Beige / marron */
            background: linear-gradient(135deg, #F5F5DC 0% 50%, #6B4226 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="beige-/-verde"] {
            /* BEIGE / VERDE */
            background: linear-gradient(135deg, #F5F5DC 0% 50%, #2E8B3E 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="beige-arena"] {
            /* Beige Arena */
            background: linear-gradient(135deg, #F5F5DC 0% 50%, #D8C49A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="beige-arena/-cc1415-d32"] {
            /* Beige Arena/ CC1415 D32 */
            background: linear-gradient(135deg, #F5F5DC 0% 50%, #D8C49A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="beige-arena/-cc1417"] {
            /* Beige Arena/ CC1417 */
            background: linear-gradient(135deg, #F5F5DC 0% 50%, #D8C49A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="beige-arena/-cc1465-d32"] {
            /* Beige Arena/ CC1465 D32 */
            background: linear-gradient(135deg, #F5F5DC 0% 50%, #D8C49A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="beige-arena/-cc1467"] {
            /* Beige Arena/ CC1467 */
            background: linear-gradient(135deg, #F5F5DC 0% 50%, #D8C49A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="beige-cc1983b-28"] {
            /* Beige CC1983B 28 */
            background: #F5F5DC;
        }

        .color-swatch-circle.color-swatch-circle[class~="beige-claro"] {
            /* Beige Claro */
            background: #FAFAEC;
        }

        .color-swatch-circle.color-swatch-circle[class~="beige-spotted"] {
            /* Beige Spotted */
            background: #F5F5DC;
        }

        .color-swatch-circle.color-swatch-circle[class~="beige--dance"] {
            /* Beige- Dance */
            background: #F5F5DC;
        }

        .color-swatch-circle.color-swatch-circle[class~="beige/-8044"] {
            /* Beige/ 8044 */
            background: #F5F5DC;
        }

        .color-swatch-circle.color-swatch-circle[class~="beige/-dance-plus"] {
            /* Beige/ Dance Plus */
            background: #F5F5DC;
        }

        .color-swatch-circle.color-swatch-circle[class~="beige/-marrón"],
        .color-swatch-circle.color-swatch-circle[class~="beige/-marron"] {
            /* Beige/ Marrón */
            background: linear-gradient(135deg, #F5F5DC 0% 50%, #6B4226 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="beige/-marrón-1982b-32"],
        .color-swatch-circle.color-swatch-circle[class~="beige/-marron-1982b-32"] {
            /* Beige/ Marrón 1982B 32 */
            background: linear-gradient(135deg, #F5F5DC 0% 50%, #6B4226 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="beige/-negro"] {
            /* Beige/ Negro */
            background: linear-gradient(135deg, #F5F5DC 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="beige/-negro-wf2620"] {
            /* Beige/ Negro WF2620 */
            background: linear-gradient(135deg, #F5F5DC 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="beige/-siena-t"] {
            /* Beige/ Siena t */
            background: linear-gradient(135deg, #F5F5DC 0% 50%, #A0522D 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="beige/-vaquero-m721"] {
            /* Beige/ Vaquero M721 */
            background: linear-gradient(135deg, #F5F5DC 0% 50%, #3B5B84 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="beige/amarillo"] {
            /* Beige/amarillo */
            background: linear-gradient(135deg, #F5F5DC 0% 50%, #F5D000 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="beige/negro"] {
            /* Beige/Negro */
            background: linear-gradient(135deg, #F5F5DC 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="beige/negro-wf2617"] {
            /* Beige/Negro WF2617 */
            background: linear-gradient(135deg, #F5F5DC 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="beige/negro-wf2650"] {
            /* Beige/Negro WF2650 */
            background: linear-gradient(135deg, #F5F5DC 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="berenjena"] {
            /* Berenjena */
            background: #4B2142;
        }

        .color-swatch-circle.color-swatch-circle[class~="bg-(bottle-green)"] {
            /* BG (bottle green) */
            background: #0B4F2C;
        }

        .color-swatch-circle.color-swatch-circle[class~="bk-(black)"] {
            /* BK (black) */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="black"] {
            /* Black */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="black-denim"] {
            /* Black denim */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #3B5B84 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="black-jeans"] {
            /* BLACK JEANS */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #3B5B84 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="black-piping"] {
            /* Black Piping */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="black-spotted"] {
            /* Black Spotted */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco"] {
            /* Blanco */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco-/-11500"] {
            /* Blanco / 11500 */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco-/-261100"] {
            /* Blanco / 261100 */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco-/-5009001a"] {
            /* Blanco / 5009001A */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco-/-8043"] {
            /* Blanco / 8043 */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco-/-8820"] {
            /* Blanco / 8820 */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco-/-amarillo-av"] {
            /* Blanco / amarillo AV */
            background: linear-gradient(135deg, #FFFFFF 0% 50%, #E6FF00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco-/-antracita"] {
            /* Blanco / Antracita */
            background: linear-gradient(135deg, #FFFFFF 0% 50%, #383E42 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco-/-azul"] {
            /* Blanco / Azul */
            background: linear-gradient(135deg, #FFFFFF 0% 50%, #1F5FBF 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco-/-beige"] {
            /* Blanco / Beige */
            background: linear-gradient(135deg, #FFFFFF 0% 50%, #F5F5DC 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco-/-lila"] {
            /* Blanco / lila */
            background: linear-gradient(135deg, #FFFFFF 0% 50%, #C8A2C8 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco-/-morado"] {
            /* Blanco / morado */
            background: linear-gradient(135deg, #FFFFFF 0% 50%, #6A2C91 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco-/-naranja"] {
            /* Blanco / naranja */
            background: linear-gradient(135deg, #FFFFFF 0% 50%, #F57C00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco-/-turquesa"] {
            /* Blanco / Turquesa */
            background: linear-gradient(135deg, #FFFFFF 0% 50%, #30C5C0 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco-/-verde"] {
            /* Blanco / Verde */
            background: linear-gradient(135deg, #FFFFFF 0% 50%, #2E8B3E 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco-/113604"] {
            /* Blanco /113604 */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco-/b6930"] {
            /* Blanco /B6930 */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco-antiestático"],
        .color-swatch-circle.color-swatch-circle[class~="blanco-antiestatico"] {
            /* Blanco Antiestático */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco-av"] {
            /* Blanco AV */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco-b3010"] {
            /* Blanco B3010 */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco-con-dibujos-de-colores"] {
            /* Blanco con dibujos de colores */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco-natural"] {
            /* Blanco natural */
            background: linear-gradient(135deg, #FFFFFF 0% 50%, #EFE6D2 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco-óptico"],
        .color-swatch-circle.color-swatch-circle[class~="blanco-optico"] {
            /* BLANCO ÓPTICO */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco-vintage"] {
            /* BLANCO VINTAGE */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco-vivo-blanco"] {
            /* Blanco vivo Blanco */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco-vivo-negro"] {
            /* Blanco vivo Negro */
            background: linear-gradient(135deg, #FFFFFF 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco+rombos-gris/azul-cc1417-dp32"] {
            /* Blanco+Rombos Gris/Azul CC1417 DP32 */
            background: linear-gradient(135deg, #FFFFFF 0% 33%, #8C8C8C 33% 67%, #1F5FBF 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco+rombos-salmón/-verde-cc1467-dp32"],
        .color-swatch-circle.color-swatch-circle[class~="blanco+rombos-salmon/-verde-cc1467-dp32"] {
            /* Blanco+Rombos Salmón/ Verde CC1467 DP32 */
            background: linear-gradient(135deg, #FFFFFF 0% 33%, #FA8072 33% 67%, #2E8B3E 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco--dance"] {
            /* Blanco- Dance */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/-101"] {
            /* Blanco/ 101 */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/-113613"] {
            /* Blanco/ 113613 */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/-159800"] {
            /* Blanco/ 159800 */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/-2137"] {
            /* Blanco/ 2137 */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/-2253"] {
            /* Blanco/ 2253 */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/-3019"] {
            /* Blanco/ 3019 */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/-3022"] {
            /* Blanco/ 3022 */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/-3036"] {
            /* Blanco/ 3036 */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/-4147"] {
            /* Blanco/ 4147 */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/-4148"] {
            /* Blanco/ 4148 */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/-5009001a"] {
            /* Blanco/ 5009001A */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/-6425"] {
            /* Blanco/ 6425 */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/-8044"] {
            /* Blanco/ 8044 */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/-azul"] {
            /* Blanco/ Azul */
            background: linear-gradient(135deg, #FFFFFF 0% 50%, #1F5FBF 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/-b6850"] {
            /* Blanco/ B6850 */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/-b6851"] {
            /* Blanco/ B6851 */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/-b6910"] {
            /* Blanco/ B6910 */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/-b6920"] {
            /* Blanco/ B6920 */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/-beige"] {
            /* Blanco/ Beige */
            background: linear-gradient(135deg, #FFFFFF 0% 50%, #F5F5DC 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/-c3400"] {
            /* Blanco/ C3400 */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/-cc1415"] {
            /* Blanco/ CC1415 */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/-cc1465-d36"] {
            /* Blanco/ CC1465 D36 */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/-dance-plus"] {
            /* Blanco/ Dance Plus */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/-gris"] {
            /* Blanco/ Gris */
            background: linear-gradient(135deg, #FFFFFF 0% 50%, #8C8C8C 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/-gris-1982b-32"] {
            /* Blanco/ Gris 1982B 32 */
            background: linear-gradient(135deg, #FFFFFF 0% 50%, #8C8C8C 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/-malva."] {
            /* Blanco/ Malva. */
            background: linear-gradient(135deg, #FFFFFF 0% 50%, #B784A7 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/-raya-azul"] {
            /* Blanco/ raya azul · rayas */
            background: repeating-linear-gradient(90deg, #FFFFFF 0 3px, #1F5FBF 3px 6px);
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/-raya-lila"] {
            /* Blanco/ raya lila · rayas */
            background: repeating-linear-gradient(90deg, #FFFFFF 0 3px, #C8A2C8 3px 6px);
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/-raya-marrón"],
        .color-swatch-circle.color-swatch-circle[class~="blanco/-raya-marron"] {
            /* Blanco/ raya marrón · rayas */
            background: repeating-linear-gradient(90deg, #FFFFFF 0 3px, #6B4226 3px 6px);
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/-siena"] {
            /* Blanco/ Siena */
            background: linear-gradient(135deg, #FFFFFF 0% 50%, #A0522D 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/-siena-p"] {
            /* Blanco/ Siena P */
            background: linear-gradient(135deg, #FFFFFF 0% 50%, #A0522D 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/-siena-t"] {
            /* Blanco/ Siena t */
            background: linear-gradient(135deg, #FFFFFF 0% 50%, #A0522D 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/aguamarina"] {
            /* Blanco/Aguamarina */
            background: linear-gradient(135deg, #FFFFFF 0% 50%, #7FD8C8 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/amarillo"] {
            /* Blanco/Amarillo */
            background: linear-gradient(135deg, #FFFFFF 0% 50%, #F5D000 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/aqua"] {
            /* BLANCO/AQUA */
            background: linear-gradient(135deg, #FFFFFF 0% 50%, #7FD8C8 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/azul-marino"] {
            /* BLANCO/AZUL MARINO */
            background: linear-gradient(135deg, #FFFFFF 0% 50%, #1B2A4A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/azul/marino"] {
            /* Blanco/Azul/Marino */
            background: linear-gradient(135deg, #FFFFFF 0% 33%, #1F5FBF 33% 67%, #1B2A4A 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/b6950"] {
            /* Blanco/B6950 */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/blanco"] {
            /* Blanco/Blanco */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/chocolate"] {
            /* blanco/chocolate */
            background: linear-gradient(135deg, #FFFFFF 0% 50%, #4B2E1E 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/dorado"] {
            /* Blanco/dorado */
            background: linear-gradient(135deg, #FFFFFF 0% 50%, #C9A227 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/fucsia"] {
            /* Blanco/Fucsia */
            background: linear-gradient(135deg, #FFFFFF 0% 50%, #E0218A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/gris-antracita"] {
            /* Blanco/Gris antracita */
            background: linear-gradient(135deg, #FFFFFF 0% 50%, #383E42 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/gris-claro/turquesa-claro-b6951"] {
            /* Blanco/Gris claro/Turquesa claro B6951 */
            background: linear-gradient(135deg, #FFFFFF 0% 33%, #C8C8C8 33% 67%, #8DDFDC 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/lila"] {
            /* Blanco/lila */
            background: linear-gradient(135deg, #FFFFFF 0% 50%, #C8A2C8 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/marino"] {
            /* Blanco/Marino */
            background: linear-gradient(135deg, #FFFFFF 0% 50%, #1B2A4A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/naranja"] {
            /* blanco/naranja */
            background: linear-gradient(135deg, #FFFFFF 0% 50%, #F57C00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/negro"] {
            /* blanco/negro */
            background: linear-gradient(135deg, #FFFFFF 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/pistacho"] {
            /* Blanco/Pistacho */
            background: linear-gradient(135deg, #FFFFFF 0% 50%, #93C572 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/plateado"] {
            /* Blanco/plateado */
            background: linear-gradient(135deg, #FFFFFF 0% 50%, #C0C0C0 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/rojo"] {
            /* Blanco/Rojo */
            background: linear-gradient(135deg, #FFFFFF 0% 50%, #D32F2F 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/turquesa"] {
            /* Blanco/Turquesa */
            background: linear-gradient(135deg, #FFFFFF 0% 50%, #30C5C0 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/verde"] {
            /* Blanco/Verde */
            background: linear-gradient(135deg, #FFFFFF 0% 50%, #2E8B3E 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="blanco/verde-militar"] {
            /* blanco/verde militar */
            background: linear-gradient(135deg, #FFFFFF 0% 50%, #4B5320 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="blue-camouflage"] {
            /* Blue Camouflage · camuflaje */
            background: linear-gradient(135deg, #4B5320 0 25%, #8A7F5A 25% 50%, #3A3A2A 50% 75%, #6B7A2F 75%);
        }

        .color-swatch-circle.color-swatch-circle[class~="bordeaux"] {
            /* Bordeaux */
            background: #6D1A2A;
        }

        .color-swatch-circle.color-swatch-circle[class~="bordeaux-/-5009003c"] {
            /* Bordeaux / 5009003C */
            background: #6D1A2A;
        }

        .color-swatch-circle.color-swatch-circle[class~="bordeaux-piping"] {
            /* Bordeaux Piping */
            background: #6D1A2A;
        }

        .color-swatch-circle.color-swatch-circle[class~="borgoña"],
        .color-swatch-circle.color-swatch-circle[class~="borgona"] {
            /* borgoña */
            background: #6D1A2A;
        }

        .color-swatch-circle.color-swatch-circle[class~="bosque-verde/-marrón"],
        .color-swatch-circle.color-swatch-circle[class~="bosque-verde/-marron"] {
            /* Bosque verde/ Marrón */
            background: linear-gradient(135deg, #1F4D2B 0% 33%, #2E8B3E 33% 67%, #6B4226 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="bosque-verde/-verde-caza"] {
            /* Bosque verde/ Verde caza */
            background: linear-gradient(135deg, #1F4D2B 0% 33%, #2E8B3E 33% 67%, #2F4A2F 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="botón-burdeos"],
        .color-swatch-circle.color-swatch-circle[class~="boton-burdeos"] {
            /* Botón Burdeos */
            background: #6D1A2A;
        }

        .color-swatch-circle.color-swatch-circle[class~="botón-marino"],
        .color-swatch-circle.color-swatch-circle[class~="boton-marino"] {
            /* Botón Marino */
            background: #1B2A4A;
        }

        .color-swatch-circle.color-swatch-circle[class~="botón-negro"],
        .color-swatch-circle.color-swatch-circle[class~="boton-negro"] {
            /* Botón Negro */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="bottle-green"] {
            /* bottle green */
            background: #0B4F2C;
        }

        .color-swatch-circle.color-swatch-circle[class~="brown"] {
            /* BROWN */
            background: #6B4226;
        }

        .color-swatch-circle.color-swatch-circle[class~="brw-(brown-w)"] {
            /* BRW (BROWN W) */
            background: #6B4226;
        }

        .color-swatch-circle.color-swatch-circle[class~="bu-(burgundy)"] {
            /* BU (burgundy) */
            background: #6D1A2A;
        }

        .color-swatch-circle.color-swatch-circle[class~="burdeos"] {
            /* Burdeos */
            background: #6D1A2A;
        }

        .color-swatch-circle.color-swatch-circle[class~="burdeos-(poliéster)"],
        .color-swatch-circle.color-swatch-circle[class~="burdeos-(poliester)"] {
            /* Burdeos (Poliéster) */
            background: #6D1A2A;
        }

        .color-swatch-circle.color-swatch-circle[class~="burdeos-tejano"] {
            /* Burdeos tejano */
            background: linear-gradient(135deg, #6D1A2A 0% 50%, #3B5B84 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="burdeos."] {
            /* Burdeos. */
            background: #6D1A2A;
        }

        .color-swatch-circle.color-swatch-circle[class~="burdeos/333"] {
            /* Burdeos/333 */
            background: #6D1A2A;
        }

        .color-swatch-circle.color-swatch-circle[class~="burdeos/589"] {
            /* Burdeos/589 */
            background: #6D1A2A;
        }

        .color-swatch-circle.color-swatch-circle[class~="burnt-orange"] {
            /* burnt orange */
            background: #F57C00;
        }

        .color-swatch-circle.color-swatch-circle[class~="c/-001"] {
            /* C/ 001 */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="c/-101"] {
            /* C/ 101 */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="c/-103"] {
            /* C/ 103 */
            background: #3A6FD8;
        }

        .color-swatch-circle.color-swatch-circle[class~="c/-104"] {
            /* C/ 104 */
            background: #1B2A4A;
        }

        .color-swatch-circle.color-swatch-circle[class~="c/-105"] {
            /* C/ 105 */
            background: #D32F2F;
        }

        .color-swatch-circle.color-swatch-circle[class~="c/-106"] {
            /* C/ 106 */
            background: #F4A6C1;
        }

        .color-swatch-circle.color-swatch-circle[class~="c/-107"] {
            /* C/ 107 */
            background: #9AD1F0;
        }

        .color-swatch-circle.color-swatch-circle[class~="c/-108"] {
            /* C/ 108 */
            background: #2E8B3E;
        }

        .color-swatch-circle.color-swatch-circle[class~="c/-109"] {
            /* C/ 109 */
            background: #8C8C8C;
        }

        .color-swatch-circle.color-swatch-circle[class~="c/-110"] {
            /* C/ 110 */
            background: #F5F5DC;
        }

        .color-swatch-circle.color-swatch-circle[class~="c/-110-beige"] {
            /* C/ 110 Beige */
            background: #F5F5DC;
        }

        .color-swatch-circle.color-swatch-circle[class~="c/-111"] {
            /* C/ 111 */
            background: #F5D000;
        }

        .color-swatch-circle.color-swatch-circle[class~="c/-112"] {
            /* C/ 112 */
            background: #6D1A2A;
        }

        .color-swatch-circle.color-swatch-circle[class~="c/-115"] {
            /* C/ 115 */
            background: #30C5C0;
        }

        .color-swatch-circle.color-swatch-circle[class~="c/-116"] {
            /* C/ 116 */
            background: #F57C00;
        }

        .color-swatch-circle.color-swatch-circle[class~="c/-117"] {
            /* C/ 117 */
            background: #D4D4D2;
        }

        .color-swatch-circle.color-swatch-circle[class~="c/-118"] {
            /* C/ 118 */
            background: #0B4F2C;
        }

        .color-swatch-circle.color-swatch-circle[class~="c/-119"] {
            /* C/ 119 */
            background: #B784A7;
        }

        .color-swatch-circle.color-swatch-circle[class~="c/-121"] {
            /* C/ 121 */
            background: #6B7A2F;
        }

        .color-swatch-circle.color-swatch-circle[class~="c/-122"] {
            /* C/ 122 */
            background: #F3E5AB;
        }

        .color-swatch-circle.color-swatch-circle[class~="c/-123"] {
            /* C/ 123 */
            background: #C8A2C8;
        }

        .color-swatch-circle.color-swatch-circle[class~="c/-123-lila"] {
            /* C/ 123 Lila */
            background: #C8A2C8;
        }

        .color-swatch-circle.color-swatch-circle[class~="c/-124"] {
            /* C/ 124 */
            background: #6B4226;
        }

        .color-swatch-circle.color-swatch-circle[class~="c/-125"] {
            /* C/ 125 */
            background: #E0218A;
        }

        .color-swatch-circle.color-swatch-circle[class~="c/-126"] {
            /* C/ 126 */
            background: #9F9F8F;
        }

        .color-swatch-circle.color-swatch-circle[class~="c/-127"] {
            /* C/ 127 */
            background: #93C572;
        }

        .color-swatch-circle.color-swatch-circle[class~="c/-128"] {
            /* C/ 128 */
            background: #D9A441;
        }

        .color-swatch-circle.color-swatch-circle[class~="c/-202"] {
            /* C/ 202 */
            background: #8C8C8C;
        }

        .color-swatch-circle.color-swatch-circle[class~="c/-205"] {
            /* C/ 205 */
            background: #1F5FBF;
        }

        .color-swatch-circle.color-swatch-circle[class~="c/-5103-camuflaje"] {
            /* C/ 5103 Camuflaje · camuflaje */
            background: linear-gradient(135deg, #4B5320 0 25%, #8A7F5A 25% 50%, #3A3A2A 50% 75%, #6B7A2F 75%);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/001-negro"] {
            /* C/001 Negro */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="c/104-marino"] {
            /* C/104 Marino */
            background: #1B2A4A;
        }

        .color-swatch-circle.color-swatch-circle[class~="c/116-naranja"] {
            /* C/116 Naranja */
            background: #F57C00;
        }

        .color-swatch-circle.color-swatch-circle[class~="c/133"] {
            /* C/133 */
            background: #FF7F50;
        }

        .color-swatch-circle.color-swatch-circle[class~="c/136"] {
            /* C/136 */
            background: #6A2C91;
        }

        .color-swatch-circle.color-swatch-circle[class~="c/137-azul-azafata"] {
            /* C/137 Azul Azafata */
            background: #2A4F8F;
        }

        .color-swatch-circle.color-swatch-circle[class~="c/138"] {
            /* C/138 */
            background: #C2185B;
        }

        .color-swatch-circle.color-swatch-circle[class~="c/139"] {
            /* C/139 */
            background: #4A4F55;
        }

        .color-swatch-circle.color-swatch-circle[class~="c/219"] {
            /* C/219 */
            background: #8C7F64;
        }

        .color-swatch-circle.color-swatch-circle[class~="c/263"] {
            /* C/263 */
            background: #9AD1F0;
        }

        .color-swatch-circle.color-swatch-circle[class~="c/264"] {
            /* C/264 */
            background: #E0218A;
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2842-huellas-negras"] {
            /* C/2842 Huellas negras */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2866-lazo-rosa"] {
            /* C/2866 Lazo Rosa */
            background: #F4A6C1;
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2867-lazo-azul"] {
            /* C/2867 Lazo Azul */
            background: #1F5FBF;
        }

        .color-swatch-circle.color-swatch-circle[class~="c/4103-naranjas"] {
            /* C/4103 Naranjas */
            background: #F57C00;
        }

        .color-swatch-circle.color-swatch-circle[class~="c/432-raya-marino"] {
            /* C/432 Raya marino · rayas */
            background: repeating-linear-gradient(90deg, #1B2A4A 0 3px, #FFFFFF 3px 6px);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/433-raya-lila-/-lila"] {
            /* C/433 Raya Lila / Lila · rayas */
            background: repeating-linear-gradient(90deg, #C8A2C8 0 3px, #FFFFFF 3px 6px);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/437-raya-azulina-/-celeste"] {
            /* C/437 Raya azulina / celeste · rayas */
            background: repeating-linear-gradient(90deg, #3A6FD8 0 3px, #9AD1F0 3px 6px);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/439-raya-gris"] {
            /* C/439 Raya Gris · rayas */
            background: repeating-linear-gradient(90deg, #8C8C8C 0 3px, #FFFFFF 3px 6px);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/5101-olivas"] {
            /* C/5101 Olivas */
            background: #6B7A2F;
        }

        .color-swatch-circle.color-swatch-circle[class~="c/826-vaquero-marino"] {
            /* c/826 Vaquero Marino */
            background: linear-gradient(135deg, #3B5B84 0% 50%, #1B2A4A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="ca-(cardinal)"] {
            /* CA (cardinal) */
            background: #C41E3A;
        }

        .color-swatch-circle.color-swatch-circle[class~="cacao"] {
            /* Cacao */
            background: #5C3A21;
        }

        .color-swatch-circle.color-swatch-circle[class~="camel"] {
            /* Camel */
            background: #C19A6B;
        }

        .color-swatch-circle.color-swatch-circle[class~="camel-oscuro"] {
            /* Camel Oscuro */
            background: #7D6446;
        }

        .color-swatch-circle.color-swatch-circle[class~="camouflage-/-600014"] {
            /* Camouflage / 600014 · camuflaje */
            background: linear-gradient(135deg, #4B5320 0 25%, #8A7F5A 25% 50%, #3A3A2A 50% 75%, #6B7A2F 75%);
        }

        .color-swatch-circle.color-swatch-circle[class~="camuflaje"] {
            /* Camuflaje · camuflaje */
            background: linear-gradient(135deg, #4B5320 0 25%, #8A7F5A 25% 50%, #3A3A2A 50% 75%, #6B7A2F 75%);
        }

        .color-swatch-circle.color-swatch-circle[class~="camuflaje-bosque-marrón"],
        .color-swatch-circle.color-swatch-circle[class~="camuflaje-bosque-marron"] {
            /* Camuflaje bosque marrón · camuflaje */
            background: linear-gradient(135deg, #4B5320 0 25%, #8A7F5A 25% 50%, #3A3A2A 50% 75%, #6B7A2F 75%);
        }

        .color-swatch-circle.color-swatch-circle[class~="camuflaje-bosque-verde"] {
            /* Camuflaje Bosque Verde · camuflaje */
            background: linear-gradient(135deg, #4B5320 0 25%, #8A7F5A 25% 50%, #3A3A2A 50% 75%, #6B7A2F 75%);
        }

        .color-swatch-circle.color-swatch-circle[class~="camuflaje-gris/negro"] {
            /* Camuflaje Gris/Negro · camuflaje */
            background: linear-gradient(135deg, #4B5320 0 25%, #8A7F5A 25% 50%, #3A3A2A 50% 75%, #6B7A2F 75%);
        }

        .color-swatch-circle.color-swatch-circle[class~="camuflaje-marron"] {
            /* Camuflaje Marron · camuflaje */
            background: linear-gradient(135deg, #4B5320 0 25%, #8A7F5A 25% 50%, #3A3A2A 50% 75%, #6B7A2F 75%);
        }

        .color-swatch-circle.color-swatch-circle[class~="caqui/gris"] {
            /* Caqui/Gris */
            background: linear-gradient(135deg, #7A7A52 0% 50%, #8C8C8C 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="caramelo-marrón-|-natural"],
        .color-swatch-circle.color-swatch-circle[class~="caramelo-marron-|-natural"] {
            /* Caramelo Marrón | Natural */
            background: linear-gradient(135deg, #B5651D 0% 33%, #6B4226 33% 67%, #EFE6D2 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="caramelo-marrón-|-negro"],
        .color-swatch-circle.color-swatch-circle[class~="caramelo-marron-|-negro"] {
            /* Caramelo Marrón | Negro */
            background: linear-gradient(135deg, #B5651D 0% 33%, #6B4226 33% 67%, #1A1A1A 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="caramelo-marrón-|-piel-camel-/-natural"],
        .color-swatch-circle.color-swatch-circle[class~="caramelo-marron-|-piel-camel-/-natural"] {
            /* Caramelo Marrón | Piel Camel / Natural */
            background: linear-gradient(135deg, #B5651D 0% 25%, #6B4226 25% 50%, #E8C4A8 50% 75%, #C19A6B 75% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="carbón"],
        .color-swatch-circle.color-swatch-circle[class~="carbon"] {
            /* carbón */
            background: #36393D;
        }

        .color-swatch-circle.color-swatch-circle[class~="celeste"] {
            /* Celeste */
            background: #9AD1F0;
        }

        .color-swatch-circle.color-swatch-circle[class~="celeste-/-amarillo-av"] {
            /* Celeste / amarillo AV */
            background: linear-gradient(135deg, #9AD1F0 0% 50%, #E6FF00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="celeste-/-blanco"] {
            /* Celeste / Blanco */
            background: linear-gradient(135deg, #9AD1F0 0% 50%, #FFFFFF 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="celeste-band-argentina"] {
            /* Celeste Band Argentina */
            background: #9AD1F0;
        }

        .color-swatch-circle.color-swatch-circle[class~="celeste/-107"] {
            /* Celeste/ 107 */
            background: #9AD1F0;
        }

        .color-swatch-circle.color-swatch-circle[class~="celeste/-b6850"] {
            /* Celeste/ B6850 */
            background: #9AD1F0;
        }

        .color-swatch-circle.color-swatch-circle[class~="celeste/-b6920"] {
            /* Celeste/ B6920 */
            background: #9AD1F0;
        }

        .color-swatch-circle.color-swatch-circle[class~="celeste/-c3400"] {
            /* Celeste/ C3400 */
            background: #9AD1F0;
        }

        .color-swatch-circle.color-swatch-circle[class~="celeste/-gris"] {
            /* Celeste/ Gris */
            background: linear-gradient(135deg, #9AD1F0 0% 50%, #8C8C8C 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="celeste/-lavanda"] {
            /* Celeste/ lavanda */
            background: linear-gradient(135deg, #9AD1F0 0% 50%, #B9A6E0 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="celeste/-negro"] {
            /* Celeste/ Negro */
            background: linear-gradient(135deg, #9AD1F0 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="celeste/107"] {
            /* Celeste/107 */
            background: #9AD1F0;
        }

        .color-swatch-circle.color-swatch-circle[class~="celeste/333"] {
            /* Celeste/333 */
            background: #9AD1F0;
        }

        .color-swatch-circle.color-swatch-circle[class~="celeste/589"] {
            /* Celeste/589 */
            background: #9AD1F0;
        }

        .color-swatch-circle.color-swatch-circle[class~="celeste/amarillo"] {
            /* Celeste/amarillo */
            background: linear-gradient(135deg, #9AD1F0 0% 50%, #F5D000 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="celeste/azulina"] {
            /* celeste/azulina */
            background: linear-gradient(135deg, #9AD1F0 0% 50%, #3A6FD8 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="celeste/blanco"] {
            /* Celeste/Blanco */
            background: linear-gradient(135deg, #9AD1F0 0% 50%, #FFFFFF 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="celeste/marino"] {
            /* celeste/marino */
            background: linear-gradient(135deg, #9AD1F0 0% 50%, #1B2A4A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="celeste/negro"] {
            /* Celeste/Negro */
            background: linear-gradient(135deg, #9AD1F0 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="ceniza/-159800"] {
            /* Ceniza/ 159800 */
            background: #B2B2AD;
        }

        .color-swatch-circle.color-swatch-circle[class~="cereza"] {
            /* Cereza */
            background: #B11A3A;
        }

        .color-swatch-circle.color-swatch-circle[class~="chocolate"] {
            /* Chocolate */
            background: #4B2E1E;
        }

        .color-swatch-circle.color-swatch-circle[class~="cian"] {
            /* Cian */
            background: #00B7D0;
        }

        .color-swatch-circle.color-swatch-circle[class~="cinta-c/crudo"] {
            /* Cinta C/Crudo */
            background: #EFE6D2;
        }

        .color-swatch-circle.color-swatch-circle[class~="cinta-c/fucsia"] {
            /* Cinta C/Fucsia */
            background: #E0218A;
        }

        .color-swatch-circle.color-swatch-circle[class~="cinta-c/negro"] {
            /* Cinta C/Negro */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="cobre"] {
            /* Cobre */
            background: #B87333;
        }

        .color-swatch-circle.color-swatch-circle[class~="colorado"] {
            /* Colorado */
            background: #C62828;
        }

        .color-swatch-circle.color-swatch-circle[class~="colorado-(poliéster)"],
        .color-swatch-circle.color-swatch-circle[class~="colorado-(poliester)"] {
            /* Colorado (Poliéster) */
            background: #C62828;
        }

        .color-swatch-circle.color-swatch-circle[class~="colorado-/-600005"] {
            /* Colorado / 600005 */
            background: #C62828;
        }

        .color-swatch-circle.color-swatch-circle[class~="colorado-/-610005"] {
            /* Colorado / 610005 */
            background: #C62828;
        }

        .color-swatch-circle.color-swatch-circle[class~="coral"] {
            /* Coral */
            background: #FF7F50;
        }

        .color-swatch-circle.color-swatch-circle[class~="coral-/-blanco"] {
            /* Coral / blanco */
            background: linear-gradient(135deg, #FF7F50 0% 50%, #FFFFFF 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="coral-fluor"] {
            /* Coral fluor */
            background: #FF7F50;
        }

        .color-swatch-circle.color-swatch-circle[class~="crema"] {
            /* Crema */
            background: #F5ECD0;
        }

        .color-swatch-circle.color-swatch-circle[class~="crudo"] {
            /* Crudo */
            background: #EFE6D2;
        }

        .color-swatch-circle.color-swatch-circle[class~="crudo/-cc1986b-21"] {
            /* Crudo/ CC1986B 21 */
            background: #EFE6D2;
        }

        .color-swatch-circle.color-swatch-circle[class~="crudo/-cc1986b-67"] {
            /* Crudo/ CC1986B 67 */
            background: #EFE6D2;
        }

        .color-swatch-circle.color-swatch-circle[class~="crudo/negro"] {
            /* Crudo/Negro */
            background: linear-gradient(135deg, #EFE6D2 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="cuadro-azulina-203"] {
            /* Cuadro azulina 203 */
            background: #3A6FD8;
        }

        .color-swatch-circle.color-swatch-circle[class~="cuadro-marino"] {
            /* CUADRO MARINO */
            background: #1B2A4A;
        }

        .color-swatch-circle.color-swatch-circle[class~="cuadro-negro--gris/776"] {
            /* Cuadro negro- gris/776 */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #8C8C8C 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="cuadro-rojo"] {
            /* CUADRO ROJO */
            background: #D32F2F;
        }

        .color-swatch-circle.color-swatch-circle[class~="cuadro-verde-205"] {
            /* Cuadro verde 205 */
            background: #2E8B3E;
        }

        .color-swatch-circle.color-swatch-circle[class~="cuadros-marengo+gris"] {
            /* Cuadros marengo+gris */
            background: linear-gradient(135deg, #4A4F55 0% 50%, #8C8C8C 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="cuadros-marino+marino"] {
            /* cuadros marino+marino */
            background: #1B2A4A;
        }

        .color-swatch-circle.color-swatch-circle[class~="dark-gray"] {
            /* dark gray */
            background: #5B5B5B;
        }

        .color-swatch-circle.color-swatch-circle[class~="dark-grey"] {
            /* dark grey */
            background: #4D4D4D;
        }

        .color-swatch-circle.color-swatch-circle[class~="dark-pink"] {
            /* dark pink */
            background: #9F6C7D;
        }

        .color-swatch-circle.color-swatch-circle[class~="db-(dark-blue)"] {
            /* DB (dark blue) */
            background: #1E3A6E;
        }

        .color-swatch-circle.color-swatch-circle[class~="denim-azul"] {
            /* Denim Azul */
            background: linear-gradient(135deg, #3B5B84 0% 50%, #1F5FBF 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="denim-azul-|-marrón-/-burdeos"],
        .color-swatch-circle.color-swatch-circle[class~="denim-azul-|-marron-/-burdeos"] {
            /* Denim Azul | Marrón / Burdeos */
            background: linear-gradient(135deg, #3B5B84 0% 25%, #1F5FBF 25% 50%, #6B4226 50% 75%, #6D1A2A 75% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="denim-azul-|-natural"] {
            /* Denim Azul | Natural */
            background: linear-gradient(135deg, #3B5B84 0% 33%, #1F5FBF 33% 67%, #EFE6D2 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="denim-azul-|-negro"] {
            /* Denim Azul | Negro */
            background: linear-gradient(135deg, #3B5B84 0% 33%, #1F5FBF 33% 67%, #1A1A1A 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="denim-azul-|-negro-/-gris"] {
            /* Denim Azul | Negro / Gris */
            background: linear-gradient(135deg, #3B5B84 0% 25%, #1F5FBF 25% 50%, #1A1A1A 50% 75%, #8C8C8C 75% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="denim-azul/-1984b-32"] {
            /* Denim Azul/ 1984B 32 */
            background: linear-gradient(135deg, #3B5B84 0% 50%, #1F5FBF 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="denim-azul/-ante-marrón-cc1981b-28"],
        .color-swatch-circle.color-swatch-circle[class~="denim-azul/-ante-marron-cc1981b-28"] {
            /* Denim Azul/ Ante Marrón CC1981B 28 */
            background: linear-gradient(135deg, #3B5B84 0% 33%, #1F5FBF 33% 67%, #6B4226 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="denim-azul/-cc1416"] {
            /* Denim Azul/ CC1416 */
            background: linear-gradient(135deg, #3B5B84 0% 50%, #1F5FBF 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="denim-azul/-cc1466"] {
            /* Denim Azul/ CC1466 */
            background: linear-gradient(135deg, #3B5B84 0% 50%, #1F5FBF 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="denim-azul/-cc1980b-28"] {
            /* Denim Azul/ CC1980B 28 */
            background: linear-gradient(135deg, #3B5B84 0% 50%, #1F5FBF 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="denim-azul/-dry-negro-cc1416-d28"] {
            /* Denim Azul/ Dry Negro CC1416 D28 */
            background: linear-gradient(135deg, #3B5B84 0% 33%, #1F5FBF 33% 67%, #1A1A1A 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="denim-azul/-negro-cc1466-d28"] {
            /* Denim Azul/ Negro CC1466 D28 */
            background: linear-gradient(135deg, #3B5B84 0% 33%, #1F5FBF 33% 67%, #1A1A1A 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="denim-beige-|-marrón-/-burdeos"],
        .color-swatch-circle.color-swatch-circle[class~="denim-beige-|-marron-/-burdeos"] {
            /* Denim Beige | Marrón / Burdeos */
            background: linear-gradient(135deg, #3B5B84 0% 25%, #F5F5DC 25% 50%, #6B4226 50% 75%, #6D1A2A 75% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="denim-beige-|-natural"] {
            /* Denim Beige | Natural */
            background: linear-gradient(135deg, #3B5B84 0% 33%, #F5F5DC 33% 67%, #EFE6D2 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="denim-beige-|-negro"] {
            /* Denim Beige | Negro */
            background: linear-gradient(135deg, #3B5B84 0% 33%, #F5F5DC 33% 67%, #1A1A1A 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="denim-beige-|-negro-/-gris"] {
            /* Denim Beige | Negro / Gris */
            background: linear-gradient(135deg, #3B5B84 0% 25%, #F5F5DC 25% 50%, #1A1A1A 50% 75%, #8C8C8C 75% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="denim-negro-/-marrón"],
        .color-swatch-circle.color-swatch-circle[class~="denim-negro-/-marron"] {
            /* Denim Negro / Marrón */
            background: linear-gradient(135deg, #3B5B84 0% 33%, #1A1A1A 33% 67%, #6B4226 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="denim-verde-|-marrón-/-burdeos"],
        .color-swatch-circle.color-swatch-circle[class~="denim-verde-|-marron-/-burdeos"] {
            /* Denim Verde | Marrón / Burdeos */
            background: linear-gradient(135deg, #3B5B84 0% 25%, #2E8B3E 25% 50%, #6B4226 50% 75%, #6D1A2A 75% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="denim-verde-|-natural"] {
            /* Denim Verde | Natural */
            background: linear-gradient(135deg, #3B5B84 0% 33%, #2E8B3E 33% 67%, #EFE6D2 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="denim-verde-|-negro"] {
            /* Denim Verde | Negro */
            background: linear-gradient(135deg, #3B5B84 0% 33%, #2E8B3E 33% 67%, #1A1A1A 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="denim-verde-|-negro-/-gris"] {
            /* Denim Verde | Negro / Gris */
            background: linear-gradient(135deg, #3B5B84 0% 25%, #2E8B3E 25% 50%, #1A1A1A 50% 75%, #8C8C8C 75% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="denim-vigore"] {
            /* Denim vigore */
            background: #3B5B84;
        }

        .color-swatch-circle.color-swatch-circle[class~="denim/-6429"] {
            /* Denim/ 6429 */
            background: #3B5B84;
        }

        .color-swatch-circle.color-swatch-circle[class~="dg-(dark-grey)"] {
            /* DG (dark grey) */
            background: #4D4D4D;
        }

        .color-swatch-circle.color-swatch-circle[class~="dgm-(dark-grey-melange)"] {
            /* DGM (dark grey melange) */
            background: linear-gradient(135deg, #4D4D4D 0% 50%, #9A9A9A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="digital-frambuesa"] {
            /* DIGITAL FRAMBUESA */
            background: #C2185B;
        }

        .color-swatch-circle.color-swatch-circle[class~="digital-marino"] {
            /* DIGITAL MARINO */
            background: #1B2A4A;
        }

        .color-swatch-circle.color-swatch-circle[class~="divine-arena"] {
            /* DIVINE ARENA */
            background: #D8C49A;
        }

        .color-swatch-circle.color-swatch-circle[class~="divine-celeste"] {
            /* DIVINE CELESTE */
            background: #9AD1F0;
        }

        .color-swatch-circle.color-swatch-circle[class~="dnv-(denim)"] {
            /* DNV (denim) */
            background: #3B5B84;
        }

        .color-swatch-circle.color-swatch-circle[class~="dorado"] {
            /* Dorado */
            background: #C9A227;
        }

        .color-swatch-circle.color-swatch-circle[class~="ecume"] {
            /* ecume */
            background: #E9E4D4;
        }

        .color-swatch-circle.color-swatch-circle[class~="estampado-corazones-azules"] {
            /* Estampado Corazones azules */
            background: #1F5FBF;
        }

        .color-swatch-circle.color-swatch-circle[class~="estampado-corazones-rosas"] {
            /* Estampado Corazones rosas */
            background: #F4A6C1;
        }

        .color-swatch-circle.color-swatch-circle[class~="estampado-corazones-verdes"] {
            /* Estampado corazones verdes */
            background: #2E8B3E;
        }

        .color-swatch-circle.color-swatch-circle[class~="flores-negro"] {
            /* Flores Negro */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="flores-rojas"] {
            /* Flores Rojas */
            background: #D32F2F;
        }

        .color-swatch-circle.color-swatch-circle[class~="frambuesa"] {
            /* Frambuesa */
            background: #C2185B;
        }

        .color-swatch-circle.color-swatch-circle[class~="french-marino/-naranja-fluor"] {
            /* FRENCH MARINO/ NARANJA FLUOR */
            background: linear-gradient(135deg, #1B2A4A 0% 50%, #FF6A00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="french-marino/blanco"] {
            /* FRENCH MARINO/BLANCO */
            background: linear-gradient(135deg, #1B2A4A 0% 50%, #FFFFFF 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="fresa"] {
            /* Fresa */
            background: #E8394A;
        }

        .color-swatch-circle.color-swatch-circle[class~="fuchsia"] {
            /* fuchsia */
            background: #E0218A;
        }

        .color-swatch-circle.color-swatch-circle[class~="fucsia"] {
            /* Fucsia */
            background: #E0218A;
        }

        .color-swatch-circle.color-swatch-circle[class~="fucsia/-b6930"] {
            /* Fucsia/ B6930 */
            background: #E0218A;
        }

        .color-swatch-circle.color-swatch-circle[class~="fucsia/-b6950"] {
            /* Fucsia/ B6950 */
            background: #E0218A;
        }

        .color-swatch-circle.color-swatch-circle[class~="fucsia/blanco"] {
            /* Fucsia/Blanco */
            background: linear-gradient(135deg, #E0218A 0% 50%, #FFFFFF 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="fucsia/gris"] {
            /* fucsia/gris */
            background: linear-gradient(135deg, #E0218A 0% 50%, #8C8C8C 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="fucsia/lavanda"] {
            /* Fucsia/Lavanda */
            background: linear-gradient(135deg, #E0218A 0% 50%, #B9A6E0 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="fuf-(fucsia-fluor)"] {
            /* FUF (fucsia fluor) */
            background: #E0218A;
        }

        .color-swatch-circle.color-swatch-circle[class~="fuscia/-vivo-gris-plomo"] {
            /* Fuscia/ vivo gris plomo */
            background: linear-gradient(135deg, #E0218A 0% 50%, #6E7378 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="girasol"] {
            /* Girasol */
            background: #FFC512;
        }

        .color-swatch-circle.color-swatch-circle[class~="gm-(grey-melange)"] {
            /* GM (grey melange) */
            background: #9A9A9A;
        }

        .color-swatch-circle.color-swatch-circle[class~="gold"] {
            /* Gold */
            background: #C9A227;
        }

        .color-swatch-circle.color-swatch-circle[class~="gr-(green)"] {
            /* GR (green) */
            background: #2E8B3E;
        }

        .color-swatch-circle.color-swatch-circle[class~="grafito"] {
            /* Grafito */
            background: #41454B;
        }

        .color-swatch-circle.color-swatch-circle[class~="granate"] {
            /* Granate */
            background: #7B1E2B;
        }

        .color-swatch-circle.color-swatch-circle[class~="granate-/-amarillo-a.v"] {
            /* Granate / amarillo A.V */
            background: linear-gradient(135deg, #7B1E2B 0% 50%, #E6FF00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="granate-/-naranja-a.v"] {
            /* Granate / naranja A.V */
            background: linear-gradient(135deg, #7B1E2B 0% 50%, #FF6A00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="granate-vigore"] {
            /* Granate vigore */
            background: #7B1E2B;
        }

        .color-swatch-circle.color-swatch-circle[class~="granate+rosa-claro"] {
            /* Granate+Rosa Claro */
            background: linear-gradient(135deg, #7B1E2B 0% 50%, #F8C8D8 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="granate/-6423"] {
            /* Granate/ 6423 */
            background: #7B1E2B;
        }

        .color-swatch-circle.color-swatch-circle[class~="granate/-gris"] {
            /* Granate/ Gris */
            background: linear-gradient(135deg, #7B1E2B 0% 50%, #8C8C8C 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="granate/6424"] {
            /* Granate/6424 */
            background: #7B1E2B;
        }

        .color-swatch-circle.color-swatch-circle[class~="granate/6426"] {
            /* Granate/6426 */
            background: #7B1E2B;
        }

        .color-swatch-circle.color-swatch-circle[class~="green-olive"] {
            /* green olive */
            background: linear-gradient(135deg, #2E8B3E 0% 50%, #6B7A2F 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="grey-/-600006"] {
            /* Grey / 600006 */
            background: #8C8C8C;
        }

        .color-swatch-circle.color-swatch-circle[class~="grey-melange"] {
            /* Grey Melange */
            background: #9A9A9A;
        }

        .color-swatch-circle.color-swatch-circle[class~="grey-mix"] {
            /* Grey Mix */
            background: #8C8C8C;
        }

        .color-swatch-circle.color-swatch-circle[class~="grey-mix-/-6100067"] {
            /* Grey mix / 6100067 */
            background: #8C8C8C;
        }

        .color-swatch-circle.color-swatch-circle[class~="grey-stripe-/-610006"] {
            /* Grey stripe / 610006 · rayas */
            background: repeating-linear-gradient(90deg, #8C8C8C 0 3px, #FFFFFF 3px 6px);
        }

        .color-swatch-circle.color-swatch-circle[class~="grey-stripe-/-6100066"] {
            /* Grey stripe / 6100066 · rayas */
            background: repeating-linear-gradient(90deg, #8C8C8C 0 3px, #FFFFFF 3px 6px);
        }

        .color-swatch-circle.color-swatch-circle[class~="grey-stripe-new"] {
            /* Grey Stripe New · rayas */
            background: repeating-linear-gradient(90deg, #8C8C8C 0 3px, #FFFFFF 3px 6px);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris"] {
            /* Gris */
            background: #8C8C8C;
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-(lana/pol.)"] {
            /* Gris (Lana/Pol.) */
            background: #8C8C8C;
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-+-amarillo-a.v."] {
            /* Gris + Amarillo A.V. */
            background: linear-gradient(135deg, #8C8C8C 0% 50%, #E6FF00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-+-celeste"] {
            /* gris + celeste */
            background: linear-gradient(135deg, #8C8C8C 0% 50%, #9AD1F0 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-+-naranja-a.v."] {
            /* Gris + Naranja A.V. */
            background: linear-gradient(135deg, #8C8C8C 0% 50%, #FF6A00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-+-negro"] {
            /* Gris + Negro */
            background: linear-gradient(135deg, #8C8C8C 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-/-2081067c"] {
            /* Gris / 2081067C */
            background: #8C8C8C;
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-/-8043"] {
            /* Gris / 8043 */
            background: #8C8C8C;
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-/-negro"] {
            /* Gris / Negro */
            background: linear-gradient(135deg, #8C8C8C 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-antracita"] {
            /* Gris Antracita */
            background: #383E42;
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-antracita-/-amarillo-fluor"] {
            /* Gris Antracita / Amarillo Fluor */
            background: linear-gradient(135deg, #383E42 0% 50%, #E6FF00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-antracita-/-negro"] {
            /* Gris antracita / negro */
            background: linear-gradient(135deg, #383E42 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-cc1983b-28"] {
            /* Gris CC1983B 28 */
            background: #8C8C8C;
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-claro"] {
            /* Gris claro */
            background: #C8C8C8;
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-claro/-azafata"] {
            /* Gris claro/ Azafata */
            background: linear-gradient(135deg, #C8C8C8 0% 50%, #2A4F8F 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-claro/-b6850"] {
            /* Gris claro/ B6850 */
            background: #C8C8C8;
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-claro/-b6920"] {
            /* Gris claro/ B6920 */
            background: #C8C8C8;
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-claro/-b6930"] {
            /* Gris claro/ B6930 */
            background: #C8C8C8;
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-claro/-marino"] {
            /* Gris claro/ Marino */
            background: linear-gradient(135deg, #C8C8C8 0% 50%, #1B2A4A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-claro/gris-oscuro"] {
            /* Gris claro/gris oscuro */
            background: linear-gradient(135deg, #C8C8C8 0% 50%, #4D4D4D 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-claro/gris/amarillo-claro-b6951"] {
            /* Gris claro/Gris/Amarillo claro B6951 */
            background: linear-gradient(135deg, #C8C8C8 0% 33%, #8C8C8C 33% 67%, #FAE573 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-claro/negro"] {
            /* gris claro/negro */
            background: linear-gradient(135deg, #C8C8C8 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-claro/salmón"],
        .color-swatch-circle.color-swatch-circle[class~="gris-claro/salmon"] {
            /* gris claro/salmón */
            background: linear-gradient(135deg, #C8C8C8 0% 50%, #FA8072 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-denim"] {
            /* Gris denim */
            background: linear-gradient(135deg, #8C8C8C 0% 50%, #3B5B84 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-hielo/333"] {
            /* Gris Hielo/333 */
            background: #DDE3E6;
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-hielo/589"] {
            /* Gris Hielo/589 */
            background: #DDE3E6;
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-jaspeado"] {
            /* gris jaspeado */
            background: #9A9A9A;
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-marengo"] {
            /* Gris marengo */
            background: #4A4F55;
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-marengo-/-139"] {
            /* Gris marengo / 139 */
            background: #4A4F55;
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-marengo-/-negro"] {
            /* Gris Marengo / Negro */
            background: linear-gradient(135deg, #4A4F55 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-marengo/-449700"] {
            /* Gris Marengo/ 449700 */
            background: #4A4F55;
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-marengo/negro"] {
            /* Gris Marengo/Negro */
            background: linear-gradient(135deg, #4A4F55 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-medio"] {
            /* Gris medio */
            background: #8C8C8C;
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-medio/-6429"] {
            /* Gris medio/ 6429 */
            background: #8C8C8C;
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-mescla/naranja"] {
            /* GRIS MESCLA/NARANJA */
            background: linear-gradient(135deg, #9A9A9A 0% 50%, #F57C00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-mineral/negro"] {
            /* GRIS MINERAL/NEGRO */
            background: linear-gradient(135deg, #8C8C8C 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-oscuro"] {
            /* Gris oscuro */
            background: #4D4D4D;
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-oscuro-/-negro"] {
            /* Gris Oscuro / Negro */
            background: linear-gradient(135deg, #4D4D4D 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-oscuro-y-claro/negro"] {
            /* Gris oscuro y claro/Negro */
            background: linear-gradient(135deg, #4D4D4D 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-oscuro/-negro"] {
            /* Gris oscuro/ Negro */
            background: linear-gradient(135deg, #4D4D4D 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-oscuro/-negro-/verde-lima-fw2758"] {
            /* Gris Oscuro/ Negro /Verde Lima FW2758 */
            background: linear-gradient(135deg, #4D4D4D 0% 33%, #1A1A1A 33% 67%, #A6D608 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-oscuro/-negro/-verde-lima-av-wf2720"] {
            /* Gris Oscuro/ Negro/ Verde lima AV WF2720 */
            background: linear-gradient(135deg, #4D4D4D 0% 33%, #1A1A1A 33% 67%, #A6D608 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-oscuro/-negro/-verde-lima-wf2717"] {
            /* Gris Oscuro/ Negro/ Verde lima WF2717 */
            background: linear-gradient(135deg, #4D4D4D 0% 33%, #1A1A1A 33% 67%, #A6D608 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-oscuro/-negro/-verde-lima-wf2720"] {
            /* Gris Oscuro/ Negro/ Verde lima WF2720 */
            background: linear-gradient(135deg, #4D4D4D 0% 33%, #1A1A1A 33% 67%, #A6D608 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-oscuro/-negro/-verde-lima-wf2727"] {
            /* Gris Oscuro/ Negro/ Verde lima WF2727 */
            background: linear-gradient(135deg, #4D4D4D 0% 33%, #1A1A1A 33% 67%, #A6D608 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-oscuro/-negro/-verde-lima-wf2752"] {
            /* Gris Oscuro/ Negro/ Verde lima WF2752 */
            background: linear-gradient(135deg, #4D4D4D 0% 33%, #1A1A1A 33% 67%, #A6D608 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-oscuro/-verde-lima-wf2700"] {
            /* Gris Oscuro/ Verde lima WF2700 */
            background: linear-gradient(135deg, #4D4D4D 0% 50%, #A6D608 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-oscuro/-verde-lima-wf2758"] {
            /* Gris Oscuro/ Verde lima WF2758 */
            background: linear-gradient(135deg, #4D4D4D 0% 50%, #A6D608 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-oscuro/gris-claro"] {
            /* Gris oscuro/Gris claro */
            background: linear-gradient(135deg, #4D4D4D 0% 50%, #C8C8C8 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-oscuro/negro"] {
            /* Gris oscuro/Negro */
            background: linear-gradient(135deg, #4D4D4D 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-oscuro/negro/-verde-lima-wf2750"] {
            /* Gris Oscuro/Negro/ Verde lima WF2750 */
            background: linear-gradient(135deg, #4D4D4D 0% 33%, #1A1A1A 33% 67%, #A6D608 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-pardo"] {
            /* Gris pardo */
            background: #8C8C8C;
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-perla"] {
            /* Gris perla */
            background: #D4D4D2;
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-piedra/-cc1417"] {
            /* Gris piedra/ CC1417 */
            background: #A89F91;
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-piedra/-cc1465-d32"] {
            /* Gris Piedra/ CC1465 D32 */
            background: #A89F91;
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-piedra/-cc1467"] {
            /* Gris piedra/ CC1467 */
            background: #A89F91;
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-plata"] {
            /* Gris plata */
            background: linear-gradient(135deg, #8C8C8C 0% 50%, #C0C0C0 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-plomo"] {
            /* Gris plomo */
            background: #6E7378;
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-plomo/-vivo-negro"] {
            /* Gris plomo/ vivo negro */
            background: linear-gradient(135deg, #6E7378 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-topo"] {
            /* Gris topo */
            background: linear-gradient(135deg, #8C8C8C 0% 50%, #8B7D6B 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris-vigoré"],
        .color-swatch-circle.color-swatch-circle[class~="gris-vigore"] {
            /* Gris vigoré */
            background: #8C8C8C;
        }

        .color-swatch-circle.color-swatch-circle[class~="gris+gris-claro"] {
            /* Gris+Gris claro */
            background: linear-gradient(135deg, #8C8C8C 0% 50%, #C8C8C8 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris+rojo+amarillo-a.v."] {
            /* Gris+Rojo+Amarillo A.V. */
            background: linear-gradient(135deg, #8C8C8C 0% 33%, #D32F2F 33% 67%, #E6FF00 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris--dance"] {
            /* Gris- Dance */
            background: #8C8C8C;
        }

        .color-swatch-circle.color-swatch-circle[class~="gris/-159800"] {
            /* Gris/ 159800 */
            background: #8C8C8C;
        }

        .color-swatch-circle.color-swatch-circle[class~="gris/-2082067c"] {
            /* Gris/ 2082067C */
            background: #8C8C8C;
        }

        .color-swatch-circle.color-swatch-circle[class~="gris/-5009067c"] {
            /* Gris/ 5009067C */
            background: #8C8C8C;
        }

        .color-swatch-circle.color-swatch-circle[class~="gris/-6430"] {
            /* Gris/ 6430 */
            background: #8C8C8C;
        }

        .color-swatch-circle.color-swatch-circle[class~="gris/-701.176223"] {
            /* Gris/ 701.176223 */
            background: #8C8C8C;
        }

        .color-swatch-circle.color-swatch-circle[class~="gris/-8044"] {
            /* Gris/ 8044 */
            background: #8C8C8C;
        }

        .color-swatch-circle.color-swatch-circle[class~="gris/-b6850"] {
            /* Gris/ B6850 */
            background: #8C8C8C;
        }

        .color-swatch-circle.color-swatch-circle[class~="gris/-b6920"] {
            /* Gris/ B6920 */
            background: #8C8C8C;
        }

        .color-swatch-circle.color-swatch-circle[class~="gris/-b6930"] {
            /* Gris/ B6930 */
            background: #8C8C8C;
        }

        .color-swatch-circle.color-swatch-circle[class~="gris/-blanco-141530"] {
            /* Gris/ Blanco 141530 */
            background: linear-gradient(135deg, #8C8C8C 0% 50%, #FFFFFF 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris/-cc1415-d32"] {
            /* Gris/ CC1415 D32 */
            background: #8C8C8C;
        }

        .color-swatch-circle.color-swatch-circle[class~="gris/-dance-plus"] {
            /* Gris/ Dance Plus */
            background: #8C8C8C;
        }

        .color-swatch-circle.color-swatch-circle[class~="gris/-gris"] {
            /* Gris/ Gris */
            background: #8C8C8C;
        }

        .color-swatch-circle.color-swatch-circle[class~="gris/-gris-1982b-32"] {
            /* Gris/ Gris 1982B 32 */
            background: #8C8C8C;
        }

        .color-swatch-circle.color-swatch-circle[class~="gris/-siena-t"] {
            /* Gris/ Siena t */
            background: linear-gradient(135deg, #8C8C8C 0% 50%, #A0522D 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris/-verde-lima"] {
            /* Gris/ Verde Lima */
            background: linear-gradient(135deg, #8C8C8C 0% 50%, #A6D608 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris/333"] {
            /* Gris/333 */
            background: #8C8C8C;
        }

        .color-swatch-circle.color-swatch-circle[class~="gris/6427"] {
            /* Gris/6427 */
            background: #8C8C8C;
        }

        .color-swatch-circle.color-swatch-circle[class~="gris/amarillo"] {
            /* Gris/Amarillo */
            background: linear-gradient(135deg, #8C8C8C 0% 50%, #F5D000 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris/amarillo-fluor"] {
            /* GRIS/AMARILLO FLUOR */
            background: linear-gradient(135deg, #8C8C8C 0% 50%, #E6FF00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris/azafata"] {
            /* gris/azafata */
            background: linear-gradient(135deg, #8C8C8C 0% 50%, #2A4F8F 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris/azulina"] {
            /* Gris/Azulina */
            background: linear-gradient(135deg, #8C8C8C 0% 50%, #3A6FD8 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris/blanco-h141530"] {
            /* Gris/Blanco H141530 */
            background: linear-gradient(135deg, #8C8C8C 0% 50%, #FFFFFF 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris/celeste"] {
            /* Gris/Celeste */
            background: linear-gradient(135deg, #8C8C8C 0% 50%, #9AD1F0 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris/granate"] {
            /* Gris/Granate */
            background: linear-gradient(135deg, #8C8C8C 0% 50%, #7B1E2B 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris/gris"] {
            /* Gris/Gris */
            background: #8C8C8C;
        }

        .color-swatch-circle.color-swatch-circle[class~="gris/marino-wf2617"] {
            /* Gris/Marino WF2617 */
            background: linear-gradient(135deg, #8C8C8C 0% 50%, #1B2A4A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris/marino-wf2620"] {
            /* Gris/Marino WF2620 */
            background: linear-gradient(135deg, #8C8C8C 0% 50%, #1B2A4A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris/marino-wf2650"] {
            /* Gris/Marino WF2650 */
            background: linear-gradient(135deg, #8C8C8C 0% 50%, #1B2A4A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris/naranja"] {
            /* Gris/Naranja */
            background: linear-gradient(135deg, #8C8C8C 0% 50%, #F57C00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris/naranja-fluor"] {
            /* GRIS/NARANJA FLUOR */
            background: linear-gradient(135deg, #8C8C8C 0% 50%, #FF6A00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris/negro"] {
            /* Gris/Negro */
            background: linear-gradient(135deg, #8C8C8C 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris/negro-wf2616"] {
            /* Gris/Negro WF2616 */
            background: linear-gradient(135deg, #8C8C8C 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris/negro-wf2880"] {
            /* Gris/Negro WF2880 */
            background: linear-gradient(135deg, #8C8C8C 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris/negro/naranja-a.v"] {
            /* Gris/Negro/Naranja A.v */
            background: linear-gradient(135deg, #8C8C8C 0% 33%, #1A1A1A 33% 67%, #FF6A00 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris/negro/verde-flúor"],
        .color-swatch-circle.color-swatch-circle[class~="gris/negro/verde-fluor"] {
            /* Gris/Negro/Verde flúor */
            background: linear-gradient(135deg, #8C8C8C 0% 33%, #1A1A1A 33% 67%, #4CFF00 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris/rojo"] {
            /* Gris/Rojo */
            background: linear-gradient(135deg, #8C8C8C 0% 50%, #D32F2F 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="gris/verde"] {
            /* Gris/verde */
            background: linear-gradient(135deg, #8C8C8C 0% 50%, #2E8B3E 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="grosella"] {
            /* Grosella */
            background: #9B1B30;
        }

        .color-swatch-circle.color-swatch-circle[class~="hemp"] {
            /* hemp */
            background: #B5A98A;
        }

        .color-swatch-circle.color-swatch-circle[class~="hueso"] {
            /* Hueso */
            background: #E6DCC5;
        }

        .color-swatch-circle.color-swatch-circle[class~="ice-cream"] {
            /* Ice cream */
            background: #F5ECD0;
        }

        .color-swatch-circle.color-swatch-circle[class~="incolora"] {
            /* Incolora */
            background: transparent;
        }

        .color-swatch-circle.color-swatch-circle[class~="indigo"] {
            /* Indigo */
            background: #3F3F8F;
        }

        .color-swatch-circle.color-swatch-circle[class~="indigo-denim"] {
            /* Indigo denim */
            background: linear-gradient(135deg, #3F3F8F 0% 50%, #3B5B84 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="indigo-denim-marrón"],
        .color-swatch-circle.color-swatch-circle[class~="indigo-denim-marron"] {
            /* Indigo denim marrón */
            background: linear-gradient(135deg, #3F3F8F 0% 33%, #3B5B84 33% 67%, #6B4226 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="indigo-tejano"] {
            /* Indigo tejano */
            background: linear-gradient(135deg, #3F3F8F 0% 50%, #3B5B84 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="iron"] {
            /* Iron */
            background: #5A5E63;
        }

        .color-swatch-circle.color-swatch-circle[class~="jean"] {
            /* Jean */
            background: #3B5B84;
        }

        .color-swatch-circle.color-swatch-circle[class~="jeans"] {
            /* Jeans */
            background: #3B5B84;
        }

        .color-swatch-circle.color-swatch-circle[class~="jeans-/-2081070f"] {
            /* JEANS / 2081070F */
            background: #3B5B84;
        }

        .color-swatch-circle.color-swatch-circle[class~="jeans-new"] {
            /* Jeans New */
            background: #3B5B84;
        }

        .color-swatch-circle.color-swatch-circle[class~="jeans/-208207f"] {
            /* Jeans/ 208207F */
            background: #3B5B84;
        }

        .color-swatch-circle.color-swatch-circle[class~="kaki"] {
            /* Kaki */
            background: #7A7A52;
        }

        .color-swatch-circle.color-swatch-circle[class~="kaki-+-negro"] {
            /* Kaki + Negro */
            background: linear-gradient(135deg, #7A7A52 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="kaki-b2010"] {
            /* Kaki B2010 */
            background: #7A7A52;
        }

        .color-swatch-circle.color-swatch-circle[class~="kaki-cc1985b-31"] {
            /* Kaki CC1985B 31 */
            background: #7A7A52;
        }

        .color-swatch-circle.color-swatch-circle[class~="kamel"] {
            /* Kamel */
            background: #C19A6B;
        }

        .color-swatch-circle.color-swatch-circle[class~="kelly"] {
            /* Kelly */
            background: #4CBB17;
        }

        .color-swatch-circle.color-swatch-circle[class~="kely-green"] {
            /* Kely green */
            background: linear-gradient(135deg, #4CBB17 0% 50%, #2E8B3E 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="khaki"] {
            /* Khaki */
            background: #7A7A52;
        }

        .color-swatch-circle.color-swatch-circle[class~="khaki-green"] {
            /* KHAKI GREEN */
            background: #6B6B3A;
        }

        .color-swatch-circle.color-swatch-circle[class~="khaki."] {
            /* Khaki. */
            background: #7A7A52;
        }

        .color-swatch-circle.color-swatch-circle[class~="lagoon"] {
            /* lagoon */
            background: #3AA3A3;
        }

        .color-swatch-circle.color-swatch-circle[class~="lavanda"] {
            /* Lavanda */
            background: #B9A6E0;
        }

        .color-swatch-circle.color-swatch-circle[class~="lavanda/fucsia"] {
            /* Lavanda/Fucsia */
            background: linear-gradient(135deg, #B9A6E0 0% 50%, #E0218A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="lavanda/pistacho"] {
            /* Lavanda/Pistacho */
            background: linear-gradient(135deg, #B9A6E0 0% 50%, #93C572 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="liberty-blanco"] {
            /* Liberty blanco */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="liberty-gris"] {
            /* Liberty gris */
            background: #8C8C8C;
        }

        .color-swatch-circle.color-swatch-circle[class~="light-grey"] {
            /* light grey */
            background: #C8C8C8;
        }

        .color-swatch-circle.color-swatch-circle[class~="light-khaki"] {
            /* light khaki */
            background: #B6B6A0;
        }

        .color-swatch-circle.color-swatch-circle[class~="lila"] {
            /* Lila */
            background: #C8A2C8;
        }

        .color-swatch-circle.color-swatch-circle[class~="lila-/-8820"] {
            /* Lila / 8820 */
            background: #C8A2C8;
        }

        .color-swatch-circle.color-swatch-circle[class~="lila."] {
            /* Lila. */
            background: #C8A2C8;
        }

        .color-swatch-circle.color-swatch-circle[class~="lila/verde-menta"] {
            /* lila/verde menta */
            background: linear-gradient(135deg, #C8A2C8 0% 50%, #98E0C0 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="lilla"] {
            /* Lilla */
            background: #C8A2C8;
        }

        .color-swatch-circle.color-swatch-circle[class~="lime"] {
            /* lime */
            background: #A6D608;
        }

        .color-swatch-circle.color-swatch-circle[class~="lm-(lime)"] {
            /* LM (lime) */
            background: #A6D608;
        }

        .color-swatch-circle.color-swatch-circle[class~="lmf-(lime-fluor)"] {
            /* LMF (lime fluor) */
            background: #A6D608;
        }

        .color-swatch-circle.color-swatch-circle[class~="ls-(lime-stone)"] {
            /* LS (lime stone) */
            background: linear-gradient(135deg, #A6D608 0% 50%, #A89F91 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="magenta"] {
            /* Magenta */
            background: #E0218A;
        }

        .color-swatch-circle.color-swatch-circle[class~="malva"] {
            /* Malva */
            background: #B784A7;
        }

        .color-swatch-circle.color-swatch-circle[class~="malva/marino"] {
            /* Malva/Marino */
            background: linear-gradient(135deg, #B784A7 0% 50%, #1B2A4A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="mango"] {
            /* Mango */
            background: #FFB347;
        }

        .color-swatch-circle.color-swatch-circle[class~="marengo/negro"] {
            /* Marengo/Negro */
            background: linear-gradient(135deg, #4A4F55 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marfil"] {
            /* Marfil */
            background: #F3EFE0;
        }

        .color-swatch-circle.color-swatch-circle[class~="marfil-/-158600"] {
            /* Marfil / 158600 */
            background: #F3EFE0;
        }

        .color-swatch-circle.color-swatch-circle[class~="marfil/-159500"] {
            /* Marfil/ 159500 */
            background: #F3EFE0;
        }

        .color-swatch-circle.color-swatch-circle[class~="marfil/-159800"] {
            /* Marfil/ 159800 */
            background: #F3EFE0;
        }

        .color-swatch-circle.color-swatch-circle[class~="marino"] {
            /* Marino */
            background: #1B2A4A;
        }

        .color-swatch-circle.color-swatch-circle[class~="marino-(lana)"] {
            /* Marino (Lana) */
            background: #1B2A4A;
        }

        .color-swatch-circle.color-swatch-circle[class~="marino-+-amarillo-a.v."] {
            /* Marino + Amarillo A.V. */
            background: linear-gradient(135deg, #1B2A4A 0% 50%, #E6FF00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marino-+-amarillo-flúor"],
        .color-swatch-circle.color-swatch-circle[class~="marino-+-amarillo-fluor"] {
            /* Marino + Amarillo Flúor */
            background: linear-gradient(135deg, #1B2A4A 0% 50%, #E6FF00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marino-+-naranja-a.v."] {
            /* Marino + Naranja A.V. */
            background: linear-gradient(135deg, #1B2A4A 0% 50%, #FF6A00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marino-+-naranja-flúor"],
        .color-swatch-circle.color-swatch-circle[class~="marino-+-naranja-fluor"] {
            /* Marino + Naranja Flúor */
            background: linear-gradient(135deg, #1B2A4A 0% 50%, #FF6A00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marino-+-rojo-a.v."] {
            /* Marino + Rojo A.V. */
            background: linear-gradient(135deg, #1B2A4A 0% 50%, #FF1F1F 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marino-+-verde-lima"] {
            /* Marino + Verde Lima */
            background: linear-gradient(135deg, #1B2A4A 0% 50%, #A6D608 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marino-/-amarillo-av"] {
            /* Marino / amarillo AV */
            background: linear-gradient(135deg, #1B2A4A 0% 50%, #E6FF00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marino-/-amarillo-fluor"] {
            /* Marino / Amarillo Fluor */
            background: linear-gradient(135deg, #1B2A4A 0% 50%, #E6FF00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marino-/-azul"] {
            /* Marino / azul */
            background: linear-gradient(135deg, #1B2A4A 0% 50%, #1F5FBF 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marino-/-blanco"] {
            /* Marino / Blanco */
            background: linear-gradient(135deg, #1B2A4A 0% 50%, #FFFFFF 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marino-/-gris-antracita"] {
            /* Marino / Gris antracita */
            background: linear-gradient(135deg, #1B2A4A 0% 50%, #383E42 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marino-/-naranja-fluor"] {
            /* Marino / Naranja Fluor */
            background: linear-gradient(135deg, #1B2A4A 0% 50%, #FF6A00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marino-97560"] {
            /* Marino 97560 */
            background: #1B2A4A;
        }

        .color-swatch-circle.color-swatch-circle[class~="marino-cc1983b-28"] {
            /* Marino CC1983B 28 */
            background: #1B2A4A;
        }

        .color-swatch-circle.color-swatch-circle[class~="marino-oscuro"] {
            /* Marino oscuro */
            background: #121B30;
        }

        .color-swatch-circle.color-swatch-circle[class~="marino-puntos"] {
            /* MARINO PUNTOS */
            background: #1B2A4A;
        }

        .color-swatch-circle.color-swatch-circle[class~="marino+rojo+amarillo-a.v."] {
            /* Marino+Rojo+Amarillo A.V. */
            background: linear-gradient(135deg, #1B2A4A 0% 33%, #D32F2F 33% 67%, #E6FF00 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marino+verde-flúor"],
        .color-swatch-circle.color-swatch-circle[class~="marino+verde-fluor"] {
            /* Marino+Verde Flúor */
            background: linear-gradient(135deg, #1B2A4A 0% 50%, #4CFF00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marino/-104"] {
            /* Marino/ 104 */
            background: #1B2A4A;
        }

        .color-swatch-circle.color-swatch-circle[class~="marino/-1413"] {
            /* Marino/ 1413 */
            background: #1B2A4A;
        }

        .color-swatch-circle.color-swatch-circle[class~="marino/-1414"] {
            /* Marino/ 1414 */
            background: #1B2A4A;
        }

        .color-swatch-circle.color-swatch-circle[class~="marino/-1415"] {
            /* Marino/ 1415 */
            background: #1B2A4A;
        }

        .color-swatch-circle.color-swatch-circle[class~="marino/-2138"] {
            /* Marino/ 2138 */
            background: #1B2A4A;
        }

        .color-swatch-circle.color-swatch-circle[class~="marino/-2254"] {
            /* Marino/ 2254 */
            background: #1B2A4A;
        }

        .color-swatch-circle.color-swatch-circle[class~="marino/-3036"] {
            /* Marino/ 3036 */
            background: #1B2A4A;
        }

        .color-swatch-circle.color-swatch-circle[class~="marino/-5009006c"] {
            /* Marino/ 5009006C */
            background: #1B2A4A;
        }

        .color-swatch-circle.color-swatch-circle[class~="marino/-b6851"] {
            /* Marino/ B6851 */
            background: #1B2A4A;
        }

        .color-swatch-circle.color-swatch-circle[class~="marino/-b6910"] {
            /* Marino/ B6910 */
            background: #1B2A4A;
        }

        .color-swatch-circle.color-swatch-circle[class~="marino/-c104"] {
            /* Marino/ C104 */
            background: #1B2A4A;
        }

        .color-swatch-circle.color-swatch-circle[class~="marino/-c3400"] {
            /* Marino/ C3400 */
            background: #1B2A4A;
        }

        .color-swatch-circle.color-swatch-circle[class~="marino/-marino-oscuro/-rojo-av-wf2720"] {
            /* Marino/ Marino Oscuro/ Rojo AV WF2720 */
            background: linear-gradient(135deg, #1B2A4A 0% 33%, #121B30 33% 67%, #FF1F1F 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marino/-marino-oscuro/-rojo-av-wf2727"] {
            /* Marino/ Marino Oscuro/ Rojo AV WF2727 */
            background: linear-gradient(135deg, #1B2A4A 0% 33%, #121B30 33% 67%, #FF1F1F 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marino/-marino-oscuro/-rojo-av-wf2752"] {
            /* Marino/ Marino Oscuro/ Rojo AV WF2752 */
            background: linear-gradient(135deg, #1B2A4A 0% 33%, #121B30 33% 67%, #FF1F1F 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marino/-negro"] {
            /* Marino/ Negro */
            background: linear-gradient(135deg, #1B2A4A 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marino/-negro."] {
            /* Marino/ Negro. */
            background: linear-gradient(135deg, #1B2A4A 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marino/-rojo-av-wf2700"] {
            /* Marino/ Rojo AV WF2700 */
            background: linear-gradient(135deg, #1B2A4A 0% 50%, #FF1F1F 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marino/-verde-flúor"],
        .color-swatch-circle.color-swatch-circle[class~="marino/-verde-fluor"] {
            /* Marino/ Verde flúor */
            background: linear-gradient(135deg, #1B2A4A 0% 50%, #4CFF00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marino/333"] {
            /* Marino/333 */
            background: #1B2A4A;
        }

        .color-swatch-circle.color-swatch-circle[class~="marino/589"] {
            /* Marino/589 */
            background: #1B2A4A;
        }

        .color-swatch-circle.color-swatch-circle[class~="marino/amarillo"] {
            /* Marino/Amarillo */
            background: linear-gradient(135deg, #1B2A4A 0% 50%, #F5D000 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marino/azafata"] {
            /* Marino/Azafata */
            background: linear-gradient(135deg, #1B2A4A 0% 50%, #2A4F8F 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marino/azafata-wf2858"] {
            /* Marino/Azafata WF2858 */
            background: linear-gradient(135deg, #1B2A4A 0% 50%, #2A4F8F 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marino/azafata-wf2880"] {
            /* Marino/Azafata WF2880 */
            background: linear-gradient(135deg, #1B2A4A 0% 50%, #2A4F8F 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marino/azulina"] {
            /* Marino/Azulina */
            background: linear-gradient(135deg, #1B2A4A 0% 50%, #3A6FD8 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marino/blanco"] {
            /* Marino/Blanco */
            background: linear-gradient(135deg, #1B2A4A 0% 50%, #FFFFFF 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marino/celeste"] {
            /* Marino/celeste */
            background: linear-gradient(135deg, #1B2A4A 0% 50%, #9AD1F0 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marino/gris"] {
            /* Marino/Gris */
            background: linear-gradient(135deg, #1B2A4A 0% 50%, #8C8C8C 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marino/gris-claro"] {
            /* Marino/Gris claro */
            background: linear-gradient(135deg, #1B2A4A 0% 50%, #C8C8C8 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marino/gris-wf2616"] {
            /* Marino/Gris WF2616 */
            background: linear-gradient(135deg, #1B2A4A 0% 50%, #8C8C8C 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marino/marino-oscuro/-rojo-a.v-wf2717"] {
            /* Marino/Marino Oscuro/ Rojo A.V WF2717 */
            background: linear-gradient(135deg, #1B2A4A 0% 33%, #121B30 33% 67%, #FF1F1F 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marino/marino-oscuro/-rojo-av-wf2750"] {
            /* Marino/Marino Oscuro/ Rojo AV WF2750 */
            background: linear-gradient(135deg, #1B2A4A 0% 33%, #121B30 33% 67%, #FF1F1F 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marino/marino-oscuro/-rojo-av-wf2758"] {
            /* Marino/Marino Oscuro/ Rojo AV WF2758 */
            background: linear-gradient(135deg, #1B2A4A 0% 33%, #121B30 33% 67%, #FF1F1F 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marino/marrón"],
        .color-swatch-circle.color-swatch-circle[class~="marino/marron"] {
            /* Marino/Marrón */
            background: linear-gradient(135deg, #1B2A4A 0% 50%, #6B4226 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marino/naranja"] {
            /* Marino/Naranja */
            background: linear-gradient(135deg, #1B2A4A 0% 50%, #F57C00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marino/negro"] {
            /* Marino/Negro */
            background: linear-gradient(135deg, #1B2A4A 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marino/rojo"] {
            /* Marino/Rojo */
            background: linear-gradient(135deg, #1B2A4A 0% 50%, #D32F2F 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marino/royal"] {
            /* Marino/Royal */
            background: linear-gradient(135deg, #1B2A4A 0% 50%, #2948D3 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marino/turquesa-claro"] {
            /* marino/turquesa claro */
            background: linear-gradient(135deg, #1B2A4A 0% 50%, #8DDFDC 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marino/verde"] {
            /* Marino/Verde */
            background: linear-gradient(135deg, #1B2A4A 0% 50%, #2E8B3E 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marrón"],
        .color-swatch-circle.color-swatch-circle[class~="marron"] {
            /* Marrón */
            background: #6B4226;
        }

        .color-swatch-circle.color-swatch-circle[class~="marrón-/-burdeos"],
        .color-swatch-circle.color-swatch-circle[class~="marron-/-burdeos"] {
            /* Marrón / Burdeos */
            background: linear-gradient(135deg, #6B4226 0% 50%, #6D1A2A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marrón-tostado"],
        .color-swatch-circle.color-swatch-circle[class~="marron-tostado"] {
            /* Marrón tostado */
            background: linear-gradient(135deg, #6B4226 0% 50%, #A67B5B 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marrón-transparente/-1419"],
        .color-swatch-circle.color-swatch-circle[class~="marron-transparente/-1419"] {
            /* Marrón transparente/ 1419 */
            background: linear-gradient(135deg, #6B4226 0% 50%, transparent 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marrón-verde-caza"],
        .color-swatch-circle.color-swatch-circle[class~="marron-verde-caza"] {
            /* Marrón verde Caza */
            background: linear-gradient(135deg, #6B4226 0% 50%, #2F4A2F 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marrón+beige"],
        .color-swatch-circle.color-swatch-circle[class~="marron+beige"] {
            /* Marrón+Beige */
            background: linear-gradient(135deg, #6B4226 0% 50%, #F5F5DC 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marrón/-gris"],
        .color-swatch-circle.color-swatch-circle[class~="marron/-gris"] {
            /* Marrón/ Gris */
            background: linear-gradient(135deg, #6B4226 0% 50%, #8C8C8C 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marrón/-naranja-a.v"],
        .color-swatch-circle.color-swatch-circle[class~="marron/-naranja-a.v"] {
            /* Marrón/ Naranja A.V */
            background: linear-gradient(135deg, #6B4226 0% 50%, #FF6A00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marrón/-negro"],
        .color-swatch-circle.color-swatch-circle[class~="marron/-negro"] {
            /* Marrón/ Negro */
            background: linear-gradient(135deg, #6B4226 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marron/beige"] {
            /* Marron/Beige */
            background: linear-gradient(135deg, #6B4226 0% 50%, #F5F5DC 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marrón/naranja"],
        .color-swatch-circle.color-swatch-circle[class~="marron/naranja"] {
            /* Marrón/Naranja */
            background: linear-gradient(135deg, #6B4226 0% 50%, #F57C00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="marsala"] {
            /* marsala */
            background: #8C3B45;
        }

        .color-swatch-circle.color-swatch-circle[class~="meadon-green"] {
            /* meadon green */
            background: #2E8B3E;
        }

        .color-swatch-circle.color-swatch-circle[class~="meadow-green"] {
            /* Meadow Green */
            background: linear-gradient(135deg, #6AA84F 0% 50%, #2E8B3E 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="melocotón/-b6930"],
        .color-swatch-circle.color-swatch-circle[class~="melocoton/-b6930"] {
            /* Melocotón/ B6930 */
            background: #FFB38A;
        }

        .color-swatch-circle.color-swatch-circle[class~="melocotón/b6950"],
        .color-swatch-circle.color-swatch-circle[class~="melocoton/b6950"] {
            /* Melocotón/B6950 */
            background: #FFB38A;
        }

        .color-swatch-circle.color-swatch-circle[class~="melocoton/blanco/turquesa-claro-b6951"] {
            /* Melocoton/Blanco/Turquesa claro B6951 */
            background: linear-gradient(135deg, #FFB38A 0% 33%, #FFFFFF 33% 67%, #8DDFDC 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="menta"] {
            /* Menta */
            background: #98E0C0;
        }

        .color-swatch-circle.color-swatch-circle[class~="mgw-(mint-green-w)"] {
            /* MGW (MINT GREEN W) */
            background: #2E8B3E;
        }

        .color-swatch-circle.color-swatch-circle[class~="morado"] {
            /* Morado */
            background: #6A2C91;
        }

        .color-swatch-circle.color-swatch-circle[class~="morado-/-8043"] {
            /* Morado / 8043 */
            background: #6A2C91;
        }

        .color-swatch-circle.color-swatch-circle[class~="morado-/-8262"] {
            /* Morado / 8262 */
            background: #6A2C91;
        }

        .color-swatch-circle.color-swatch-circle[class~="morado-/-blanco"] {
            /* Morado / blanco */
            background: linear-gradient(135deg, #6A2C91 0% 50%, #FFFFFF 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="morado-vigore"] {
            /* Morado Vigore */
            background: #6A2C91;
        }

        .color-swatch-circle.color-swatch-circle[class~="morado/-136"] {
            /* Morado/ 136 */
            background: #6A2C91;
        }

        .color-swatch-circle.color-swatch-circle[class~="morado/333"] {
            /* Morado/333 */
            background: #6A2C91;
        }

        .color-swatch-circle.color-swatch-circle[class~="morado/589"] {
            /* Morado/589 */
            background: #6A2C91;
        }

        .color-swatch-circle.color-swatch-circle[class~="mostaza"] {
            /* Mostaza */
            background: #D4A017;
        }

        .color-swatch-circle.color-swatch-circle[class~="mostaza-/-verde"] {
            /* Mostaza / verde */
            background: linear-gradient(135deg, #D4A017 0% 50%, #2E8B3E 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="mustard"] {
            /* mustard */
            background: #D4A017;
        }

        .color-swatch-circle.color-swatch-circle[class~="naranja"] {
            /* Naranja */
            background: #F57C00;
        }

        .color-swatch-circle.color-swatch-circle[class~="naranja-a.v"] {
            /* Naranja A.V */
            background: #FF6A00;
        }

        .color-swatch-circle.color-swatch-circle[class~="naranja-a.v."] {
            /* Naranja A.V. */
            background: #FF6A00;
        }

        .color-swatch-circle.color-swatch-circle[class~="naranja-a.v.-+-amarillo-a.v."] {
            /* Naranja A.V. + Amarillo A.V. */
            background: linear-gradient(135deg, #FF6A00 0% 50%, #E6FF00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="naranja-a.v.-+-azul-marino"] {
            /* Naranja A.V. + Azul Marino */
            background: linear-gradient(135deg, #FF6A00 0% 50%, #1B2A4A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="naranja-a.v.-+-gris"] {
            /* Naranja A.V. + Gris */
            background: linear-gradient(135deg, #FF6A00 0% 50%, #8C8C8C 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="naranja-a.v.-+-verde-oscuro"] {
            /* Naranja A.V. + Verde oscuro */
            background: linear-gradient(135deg, #FF6A00 0% 50%, #1F4D2B 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="naranja-a.v./gris-oscuro"] {
            /* Naranja A.V./Gris oscuro */
            background: linear-gradient(135deg, #FF6A00 0% 50%, #4D4D4D 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="naranja-a.v./verde-caza"] {
            /* Naranja A.V./Verde caza */
            background: linear-gradient(135deg, #FF6A00 0% 50%, #2F4A2F 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="naranja-a.v/-verde-caza"] {
            /* Naranja A.V/ Verde Caza */
            background: linear-gradient(135deg, #FF6A00 0% 50%, #2F4A2F 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="naranja-a.v/negro"] {
            /* Naranja A.V/Negro */
            background: linear-gradient(135deg, #FF6A00 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="naranja-av"] {
            /* Naranja AV */
            background: #FF6A00;
        }

        .color-swatch-circle.color-swatch-circle[class~="naranja-av-/-negro"] {
            /* Naranja AV / Negro */
            background: linear-gradient(135deg, #FF6A00 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="naranja-av/-amarillo-av"] {
            /* Naranja AV/ Amarillo AV */
            background: linear-gradient(135deg, #FF6A00 0% 50%, #E6FF00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="naranja-av/-b3795"] {
            /* Naranja Av/ B3795 */
            background: #FF6A00;
        }

        .color-swatch-circle.color-swatch-circle[class~="naranja-av/-c3933"] {
            /* Naranja AV/ C3933 */
            background: #FF6A00;
        }

        .color-swatch-circle.color-swatch-circle[class~="naranja-av/-gris-oscuro-c2705"] {
            /* Naranja AV/ Gris Oscuro C2705 */
            background: linear-gradient(135deg, #FF6A00 0% 50%, #4D4D4D 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="naranja-av/-gris-oscuro-c2715"] {
            /* Naranja AV/ Gris Oscuro C2715 */
            background: linear-gradient(135deg, #FF6A00 0% 50%, #4D4D4D 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="naranja-av/-gris-oscuro-c9241"] {
            /* Naranja AV/ Gris Oscuro C9241 */
            background: linear-gradient(135deg, #FF6A00 0% 50%, #4D4D4D 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="naranja-av/-gris-oscuro-s9201"] {
            /* Naranja AV/ Gris Oscuro S9201 */
            background: linear-gradient(135deg, #FF6A00 0% 50%, #4D4D4D 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="naranja-av/-gris-oscuro-s9211"] {
            /* Naranja AV/ Gris oscuro S9211 */
            background: linear-gradient(135deg, #FF6A00 0% 50%, #4D4D4D 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="naranja-av/-gris-oscuro-s9231"] {
            /* Naranja AV/ Gris Oscuro S9231 */
            background: linear-gradient(135deg, #FF6A00 0% 50%, #4D4D4D 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="naranja-av/-gris-oscuro-s9261"] {
            /* Naranja AV/ Gris Oscuro S9261 */
            background: linear-gradient(135deg, #FF6A00 0% 50%, #4D4D4D 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="naranja-av/-marino"] {
            /* Naranja AV/ Marino */
            background: linear-gradient(135deg, #FF6A00 0% 50%, #1B2A4A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="naranja-fluor"] {
            /* Naranja Fluor */
            background: #FF6A00;
        }

        .color-swatch-circle.color-swatch-circle[class~="naranja/gris"] {
            /* Naranja/Gris */
            background: linear-gradient(135deg, #F57C00 0% 50%, #8C8C8C 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="natural"] {
            /* Natural */
            background: #EFE6D2;
        }

        .color-swatch-circle.color-swatch-circle[class~="natural-+-cuero"] {
            /* Natural + Cuero */
            background: linear-gradient(135deg, #EFE6D2 0% 50%, #8B5A2B 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="navy"] {
            /* Navy */
            background: #1B2A4A;
        }

        .color-swatch-circle.color-swatch-circle[class~="negra/-siena"] {
            /* Negra/ Siena */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #A0522D 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro"] {
            /* Negro */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="negro-(lana/pol.)"] {
            /* Negro (Lana/Pol.) */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="negro-(poliéster)"],
        .color-swatch-circle.color-swatch-circle[class~="negro-(poliester)"] {
            /* Negro (Poliéster) */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="negro-+-amarillo-a.v."] {
            /* Negro + Amarillo A.V. */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #E6FF00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro-+-cuero"] {
            /* Negro + Cuero */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #8B5A2B 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro-+-ecopiel-negro"] {
            /* Negro + Ecopiel Negro */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="negro-+-naranja-a.v."] {
            /* Negro + Naranja A.V. */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #FF6A00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro-+-verde-menta"] {
            /* negro + verde menta */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #98E0C0 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro-/-5009002c"] {
            /* Negro / 5009002C */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="negro-/-burdeos"] {
            /* Negro / burdeos */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #6D1A2A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro-/-gris"] {
            /* Negro / Gris */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #8C8C8C 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro-/-gris-antracita"] {
            /* Negro / Gris antracita */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #383E42 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro-/-marron"] {
            /* Negro / Marron */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #6B4226 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro-/-teja"] {
            /* NEGRO / TEJA */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #B5532A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro-/-verde"] {
            /* Negro / verde */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #2E8B3E 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro-b2010"] {
            /* Negro B2010 */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="negro-c2707"] {
            /* Negro C2707 */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="negro-c2717"] {
            /* Negro C2717 */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="negro-c9243"] {
            /* Negro C9243 */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="negro-denim"] {
            /* Negro denim */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #3B5B84 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro-denim-mostaza"] {
            /* Negro denim mostaza */
            background: linear-gradient(135deg, #1A1A1A 0% 33%, #3B5B84 33% 67%, #D4A017 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro-s9203"] {
            /* Negro S9203 */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="negro-s9233"] {
            /* Negro S9233 */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="negro-s9263"] {
            /* Negro S9263 */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="negro-tejano"] {
            /* Negro tejano */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #3B5B84 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro-vigore"] {
            /* Negro Vigore */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="negro-vivo-granate"] {
            /* Negro vivo Granate */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #7B1E2B 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro-vivo-negro"] {
            /* Negro vivo Negro */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="negro+rombos-gris/azul-cc1417-dp32"] {
            /* Negro+Rombos Gris/Azul CC1417 DP32 */
            background: linear-gradient(135deg, #1A1A1A 0% 33%, #8C8C8C 33% 67%, #1F5FBF 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro+rombos-salmón/-verde-cc1467-dp32"],
        .color-swatch-circle.color-swatch-circle[class~="negro+rombos-salmon/-verde-cc1467-dp32"] {
            /* Negro+Rombos Salmón/ Verde CC1467 DP32 */
            background: linear-gradient(135deg, #1A1A1A 0% 33%, #FA8072 33% 67%, #2E8B3E 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro--dance"] {
            /* Negro- Dance */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/-2137"] {
            /* Negro/ 2137 */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/-2253"] {
            /* Negro/ 2253 */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/-3001"] {
            /* Negro/ 3001 */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/-3019"] {
            /* Negro/ 3019 */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/-3022"] {
            /* Negro/ 3022 */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/-3036"] {
            /* Negro/ 3036 */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/-4145"] {
            /* Negro/ 4145 */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/-4147"] {
            /* Negro/ 4147 */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/-4148"] {
            /* Negro/ 4148 */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/-6423"] {
            /* Negro/ 6423 */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/-6425"] {
            /* Negro/ 6425 */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/-659"] {
            /* Negro/ 659 */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/-amarillo-av-c2914"] {
            /* Negro/ Amarillo AV C2914 */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #E6FF00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/-azul"] {
            /* Negro/ Azul */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #1F5FBF 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/-b6850"] {
            /* Negro/ B6850 */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/-b6920"] {
            /* Negro/ B6920 */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/-b6930"] {
            /* Negro/ B6930 */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/-cc1415"] {
            /* Negro/ CC1415 */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/-cc1465-d36"] {
            /* Negro/ CC1465 D36 */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/-dance-plus"] {
            /* Negro/ Dance plus */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/-gris"] {
            /* Negro/ Gris */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #8C8C8C 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/-gris-claro"] {
            /* Negro/ Gris claro */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #C8C8C8 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/-gris-wf2620"] {
            /* Negro/ Gris WF2620 */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #8C8C8C 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/-naranja-av-c2914"] {
            /* Negro/ Naranja AV C2914 */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #FF6A00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/-naranja-av-c2918"] {
            /* Negro/ Naranja AV C2918 */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #FF6A00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/-negro"] {
            /* Negro/ Negro */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/-rojo-c2914"] {
            /* Negro/ Rojo C2914 */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #D32F2F 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/-siena"] {
            /* Negro/ Siena */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #A0522D 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/-siena-p"] {
            /* Negro/ Siena P */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #A0522D 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/-siena-t"] {
            /* Negro/ Siena T */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #A0522D 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/-verde-1982b-32"] {
            /* Negro/ Verde 1982B 32 */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #2E8B3E 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/-vivo-fucsia"] {
            /* Negro/ Vivo fucsia */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #E0218A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/333"] {
            /* Negro/333 */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/589"] {
            /* Negro/589 */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/6424"] {
            /* Negro/6424 */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/6426"] {
            /* Negro/6426 */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/amarillo"] {
            /* Negro/Amarillo */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #F5D000 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/amarillo-fluor"] {
            /* NEGRO/AMARILLO FLUOR */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #E6FF00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/azafata-wf2616"] {
            /* Negro/Azafata WF2616 */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #2A4F8F 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/azul-marino"] {
            /* Negro/Azul Marino */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #1B2A4A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/azulina"] {
            /* Negro/Azulina */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #3A6FD8 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/b6950"] {
            /* Negro/B6950 */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/beige"] {
            /* Negro/Beige */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #F5F5DC 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/blanco"] {
            /* Negro/blanco */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #FFFFFF 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/blanco."] {
            /* Negro/Blanco. */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #FFFFFF 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/celeste"] {
            /* Negro/Celeste */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #9AD1F0 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/dorado"] {
            /* Negro/dorado */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #C9A227 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/fucsia"] {
            /* negro/fucsia */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #E0218A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/gris"] {
            /* Negro/Gris */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #8C8C8C 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/gris-claro"] {
            /* negro/gris claro */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #C8C8C8 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/gris-wf2617"] {
            /* Negro/Gris WF2617 */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #8C8C8C 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/gris-wf2650"] {
            /* Negro/Gris WF2650 */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #8C8C8C 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/gris-wf2858"] {
            /* Negro/Gris WF2858 */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #8C8C8C 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/gris/rojo"] {
            /* Negro/Gris/Rojo */
            background: linear-gradient(135deg, #1A1A1A 0% 33%, #8C8C8C 33% 67%, #D32F2F 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/gris/rojo."] {
            /* Negro/Gris/Rojo. */
            background: linear-gradient(135deg, #1A1A1A 0% 33%, #8C8C8C 33% 67%, #D32F2F 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/lavanda"] {
            /* Negro/Lavanda */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #B9A6E0 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/lima"] {
            /* NEGRO/LIMA */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #A6D608 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/malva"] {
            /* Negro/Malva */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #B784A7 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/malva/nazareno"] {
            /* Negro/Malva/Nazareno */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #B784A7 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/naranja"] {
            /* Negro/Naranja */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #F57C00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/naranja-fluor"] {
            /* NEGRO/NARANJA FLUOR */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #FF6A00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/negro"] {
            /* Negro/Negro */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/pistacho"] {
            /* Negro/pistacho */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #93C572 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/plateado"] {
            /* Negro/plateado */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #C0C0C0 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/rojo"] {
            /* Negro/Rojo */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #D32F2F 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/rojo-wf2858"] {
            /* Negro/Rojo WF2858 */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #D32F2F 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/rojo-wf2880"] {
            /* Negro/Rojo WF2880 */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #D32F2F 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/rosa-flúor"],
        .color-swatch-circle.color-swatch-circle[class~="negro/rosa-fluor"] {
            /* Negro/Rosa Flúor */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #FF3EA5 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/terracota"] {
            /* Negro/terracota */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/turquesa"] {
            /* Negro/Turquesa */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #30C5C0 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/verde"] {
            /* Negro/Verde */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #2E8B3E 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="negro/verde-militar"] {
            /* negro/verde militar */
            background: linear-gradient(135deg, #1A1A1A 0% 50%, #4B5320 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="nobuck-negro"] {
            /* Nobuck Negro */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="ny-(navy)"] {
            /* NY (navy) */
            background: #1B2A4A;
        }

        .color-swatch-circle.color-swatch-circle[class~="nyw-(navy-w)"] {
            /* NYW (NAVY W) */
            background: #1B2A4A;
        }

        .color-swatch-circle.color-swatch-circle[class~="oliva"] {
            /* Oliva */
            background: #6B7A2F;
        }

        .color-swatch-circle.color-swatch-circle[class~="oliva-/-blanco"] {
            /* Oliva / Blanco */
            background: linear-gradient(135deg, #6B7A2F 0% 50%, #FFFFFF 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="or-(orange)"] {
            /* OR (orange) */
            background: #F57C00;
        }

        .color-swatch-circle.color-swatch-circle[class~="oro"] {
            /* Oro */
            background: #C9A227;
        }

        .color-swatch-circle.color-swatch-circle[class~="pala-amarilla"] {
            /* Pala amarilla */
            background: #F5D000;
        }

        .color-swatch-circle.color-swatch-circle[class~="pala-azul"] {
            /* Pala azul */
            background: #1F5FBF;
        }

        .color-swatch-circle.color-swatch-circle[class~="pala-morada"] {
            /* Pala morada */
            background: #6A2C91;
        }

        .color-swatch-circle.color-swatch-circle[class~="pala-naranja"] {
            /* Pala naranja */
            background: #F57C00;
        }

        .color-swatch-circle.color-swatch-circle[class~="pala-negra"] {
            /* Pala negra */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="pala-rosa"] {
            /* Pala rosa */
            background: #F4A6C1;
        }

        .color-swatch-circle.color-swatch-circle[class~="pala-verde"] {
            /* Pala verde */
            background: #2E8B3E;
        }

        .color-swatch-circle.color-swatch-circle[class~="pale-grey"] {
            /* Pale grey */
            background: #C0C0C0;
        }

        .color-swatch-circle.color-swatch-circle[class~="peri"] {
            /* Peri */
            background: #8E9BE0;
        }

        .color-swatch-circle.color-swatch-circle[class~="petróleo"],
        .color-swatch-circle.color-swatch-circle[class~="petroleo"] {
            /* Petróleo */
            background: #1F5560;
        }

        .color-swatch-circle.color-swatch-circle[class~="piel-camel-/-natural"] {
            /* Piel Camel / Natural */
            background: linear-gradient(135deg, #E8C4A8 0% 33%, #C19A6B 33% 67%, #EFE6D2 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="pink-blush"] {
            /* Pink blush */
            background: linear-gradient(135deg, #F4A6C1 0% 50%, #F2C4C9 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="pink-ribbon"] {
            /* Pink Ribbon */
            background: #F4A6C1;
        }

        .color-swatch-circle.color-swatch-circle[class~="pistacho"] {
            /* Pistacho */
            background: #93C572;
        }

        .color-swatch-circle.color-swatch-circle[class~="pistacho-/-8043"] {
            /* Pistacho / 8043 */
            background: #93C572;
        }

        .color-swatch-circle.color-swatch-circle[class~="pistacho/-127"] {
            /* Pistacho/ 127 */
            background: #93C572;
        }

        .color-swatch-circle.color-swatch-circle[class~="pk-(pink)"] {
            /* PK (pink) */
            background: #F4A6C1;
        }

        .color-swatch-circle.color-swatch-circle[class~="plata"] {
            /* Plata */
            background: #C0C0C0;
        }

        .color-swatch-circle.color-swatch-circle[class~="plata."] {
            /* Plata. */
            background: #C0C0C0;
        }

        .color-swatch-circle.color-swatch-circle[class~="plata/fucsia"] {
            /* Plata/Fucsia */
            background: linear-gradient(135deg, #C0C0C0 0% 50%, #E0218A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="plata/lavanda"] {
            /* Plata/Lavanda */
            background: linear-gradient(135deg, #C0C0C0 0% 50%, #B9A6E0 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="plomo-+-amarillo-fluor"] {
            /* Plomo + Amarillo Fluor */
            background: linear-gradient(135deg, #6E7378 0% 50%, #E6FF00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="plomo-/-amarillo-fluor"] {
            /* Plomo / Amarillo Fluor */
            background: linear-gradient(135deg, #6E7378 0% 50%, #E6FF00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="plomo-oscuro/-gris-vigore"] {
            /* Plomo oscuro/ Gris Vigore */
            background: linear-gradient(135deg, #484B4E 0% 50%, #8C8C8C 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="plomo/amarillo-av"] {
            /* PLOMO/AMARILLO AV */
            background: linear-gradient(135deg, #6E7378 0% 50%, #E6FF00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="plomo/negro"] {
            /* Plomo/Negro */
            background: linear-gradient(135deg, #6E7378 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="purple"] {
            /* purple */
            background: #6A2C91;
        }

        .color-swatch-circle.color-swatch-circle[class~="purpura"] {
            /* Purpura */
            background: #6A2C91;
        }

        .color-swatch-circle.color-swatch-circle[class~="raya-azul-4300"] {
            /* Raya azul 4300 · rayas */
            background: repeating-linear-gradient(90deg, #1F5FBF 0 3px, #FFFFFF 3px 6px);
        }

        .color-swatch-circle.color-swatch-circle[class~="raya-azulina"] {
            /* RAYA AZULINA · rayas */
            background: repeating-linear-gradient(90deg, #3A6FD8 0 3px, #FFFFFF 3px 6px);
        }

        .color-swatch-circle.color-swatch-circle[class~="raya-azulina-302"] {
            /* Raya azulina 302 · rayas */
            background: repeating-linear-gradient(90deg, #3A6FD8 0 3px, #FFFFFF 3px 6px);
        }

        .color-swatch-circle.color-swatch-circle[class~="raya-burdeos-405"] {
            /* Raya burdeos 405 · rayas */
            background: repeating-linear-gradient(90deg, #6D1A2A 0 3px, #FFFFFF 3px 6px);
        }

        .color-swatch-circle.color-swatch-circle[class~="raya-camel"] {
            /* RAYA CAMEL · rayas */
            background: repeating-linear-gradient(90deg, #C19A6B 0 3px, #FFFFFF 3px 6px);
        }

        .color-swatch-circle.color-swatch-circle[class~="raya-celeste"] {
            /* RAYA CELESTE · rayas */
            background: repeating-linear-gradient(90deg, #9AD1F0 0 3px, #FFFFFF 3px 6px);
        }

        .color-swatch-circle.color-swatch-circle[class~="raya-celeste-303"] {
            /* Raya celeste 303 · rayas */
            background: repeating-linear-gradient(90deg, #9AD1F0 0 3px, #FFFFFF 3px 6px);
        }

        .color-swatch-circle.color-swatch-circle[class~="raya-gris-/749"] {
            /* Raya gris /749 · rayas */
            background: repeating-linear-gradient(90deg, #8C8C8C 0 3px, #FFFFFF 3px 6px);
        }

        .color-swatch-circle.color-swatch-circle[class~="raya-negra"] {
            /* Raya negra · rayas */
            background: repeating-linear-gradient(90deg, #1A1A1A 0 3px, #FFFFFF 3px 6px);
        }

        .color-swatch-circle.color-swatch-circle[class~="raya-rosa-406"] {
            /* Raya rosa 406 · rayas */
            background: repeating-linear-gradient(90deg, #F4A6C1 0 3px, #FFFFFF 3px 6px);
        }

        .color-swatch-circle.color-swatch-circle[class~="raya-rosa-4600"] {
            /* Raya rosa 4600 · rayas */
            background: repeating-linear-gradient(90deg, #F4A6C1 0 3px, #FFFFFF 3px 6px);
        }

        .color-swatch-circle.color-swatch-circle[class~="raya-verde-404"] {
            /* Raya verde 404 · rayas */
            background: repeating-linear-gradient(90deg, #2E8B3E 0 3px, #FFFFFF 3px 6px);
        }

        .color-swatch-circle.color-swatch-circle[class~="raya-verde-4400"] {
            /* Raya verde 4400 · rayas */
            background: repeating-linear-gradient(90deg, #2E8B3E 0 3px, #FFFFFF 3px 6px);
        }

        .color-swatch-circle.color-swatch-circle[class~="rayas-gris/-738"] {
            /* Rayas gris/ 738 · rayas */
            background: repeating-linear-gradient(90deg, #8C8C8C 0 3px, #FFFFFF 3px 6px);
        }

        .color-swatch-circle.color-swatch-circle[class~="rayas-negro-/-gris"] {
            /* Rayas Negro / Gris · rayas */
            background: repeating-linear-gradient(90deg, #1A1A1A 0 3px, #8C8C8C 3px 6px);
        }

        .color-swatch-circle.color-swatch-circle[class~="rb-(royal-blue)"] {
            /* RB (royal blue) */
            background: #2948D3;
        }

        .color-swatch-circle.color-swatch-circle[class~="rd-(red)"] {
            /* RD (red) */
            background: #D32F2F;
        }

        .color-swatch-circle.color-swatch-circle[class~="red-alfred"] {
            /* Red alfred */
            background: #D32F2F;
        }

        .color-swatch-circle.color-swatch-circle[class~="red-square"] {
            /* Red square */
            background: #D32F2F;
        }

        .color-swatch-circle.color-swatch-circle[class~="ribete-negro"] {
            /* Ribete negro */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="riga-azzurra"] {
            /* Riga azzurra */
            background: #8FC7FF;
        }

        .color-swatch-circle.color-swatch-circle[class~="riga-bordeaux"] {
            /* Riga bordeaux */
            background: #6D1A2A;
        }

        .color-swatch-circle.color-swatch-circle[class~="riga-grigia"] {
            /* Riga grigia */
            background: #8C8C8C;
        }

        .color-swatch-circle.color-swatch-circle[class~="riga-verde"] {
            /* Riga verde */
            background: #2E8B3E;
        }

        .color-swatch-circle.color-swatch-circle[class~="rojo"] {
            /* Rojo */
            background: #D32F2F;
        }

        .color-swatch-circle.color-swatch-circle[class~="rojo-+-negro"] {
            /* Rojo + Negro */
            background: linear-gradient(135deg, #D32F2F 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="rojo-/-negro"] {
            /* Rojo / Negro */
            background: linear-gradient(135deg, #D32F2F 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="rojo-/gris-oscuro-c2716"] {
            /* Rojo /Gris Oscuro C2716 */
            background: linear-gradient(135deg, #D32F2F 0% 50%, #4D4D4D 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="rojo-a.v."] {
            /* Rojo A.V. */
            background: #FF1F1F;
        }

        .color-swatch-circle.color-swatch-circle[class~="rojo-av/-c3837"] {
            /* Rojo Av/ C3837 */
            background: #FF1F1F;
        }

        .color-swatch-circle.color-swatch-circle[class~="rojo-av/-c3887"] {
            /* Rojo Av/ C3887 */
            background: #FF1F1F;
        }

        .color-swatch-circle.color-swatch-circle[class~="rojo-bandera-españa"],
        .color-swatch-circle.color-swatch-circle[class~="rojo-bandera-espana"] {
            /* Rojo Bandera España */
            background: #D32F2F;
        }

        .color-swatch-circle.color-swatch-circle[class~="rojo-baya"] {
            /* Rojo baya */
            background: #D32F2F;
        }

        .color-swatch-circle.color-swatch-circle[class~="rojo-c/105"] {
            /* Rojo C/105 */
            background: #D32F2F;
        }

        .color-swatch-circle.color-swatch-circle[class~="rojo-ciruela"] {
            /* ROJO CIRUELA */
            background: #D32F2F;
        }

        .color-swatch-circle.color-swatch-circle[class~="rojo-coral/333"] {
            /* Rojo Coral/333 */
            background: linear-gradient(135deg, #D32F2F 0% 50%, #FF7F50 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="rojo-coral/589"] {
            /* Rojo Coral/589 */
            background: linear-gradient(135deg, #D32F2F 0% 50%, #FF7F50 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="rojo--dance"] {
            /* Rojo- Dance */
            background: #D32F2F;
        }

        .color-swatch-circle.color-swatch-circle[class~="rojo/-105"] {
            /* Rojo/ 105 */
            background: #D32F2F;
        }

        .color-swatch-circle.color-swatch-circle[class~="rojo/-dance-plus"] {
            /* Rojo/ Dance Plus */
            background: #D32F2F;
        }

        .color-swatch-circle.color-swatch-circle[class~="rojo/-gris-oscuro-s9202"] {
            /* Rojo/ Gris Oscuro S9202 */
            background: linear-gradient(135deg, #D32F2F 0% 50%, #4D4D4D 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="rojo/-gris-oscuro-s9232"] {
            /* Rojo/ Gris Oscuro S9232 */
            background: linear-gradient(135deg, #D32F2F 0% 50%, #4D4D4D 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="rojo/-siena-t"] {
            /* Rojo/ Siena t */
            background: linear-gradient(135deg, #D32F2F 0% 50%, #A0522D 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="rojo/amarillo"] {
            /* Rojo/Amarillo */
            background: linear-gradient(135deg, #D32F2F 0% 50%, #F5D000 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="rojo/amarillo-a.v"] {
            /* Rojo/Amarillo A.V */
            background: linear-gradient(135deg, #D32F2F 0% 50%, #E6FF00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="rojo/amarillo-fluor"] {
            /* ROJO/AMARILLO FLUOR */
            background: linear-gradient(135deg, #D32F2F 0% 50%, #E6FF00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="rojo/blanco"] {
            /* Rojo/Blanco */
            background: linear-gradient(135deg, #D32F2F 0% 50%, #FFFFFF 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="rojo/gris"] {
            /* Rojo/Gris */
            background: linear-gradient(135deg, #D32F2F 0% 50%, #8C8C8C 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="rojo/gris-oscuro"] {
            /* Rojo/Gris oscuro */
            background: linear-gradient(135deg, #D32F2F 0% 50%, #4D4D4D 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="rojo/negro"] {
            /* ROJO/NEGRO */
            background: linear-gradient(135deg, #D32F2F 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="rosa"] {
            /* Rosa */
            background: #F4A6C1;
        }

        .color-swatch-circle.color-swatch-circle[class~="rosa-/-fresa"] {
            /* Rosa / Fresa */
            background: linear-gradient(135deg, #F4A6C1 0% 50%, #E8394A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="rosa-/-fucsia"] {
            /* Rosa / Fucsia */
            background: linear-gradient(135deg, #F4A6C1 0% 50%, #E0218A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="rosa-claro"] {
            /* rosa claro */
            background: #F8C8D8;
        }

        .color-swatch-circle.color-swatch-circle[class~="rosa-con-dibujos"] {
            /* Rosa con Dibujos */
            background: #F4A6C1;
        }

        .color-swatch-circle.color-swatch-circle[class~="rosa-con-lunares"] {
            /* Rosa con lunares */
            background: #F4A6C1;
        }

        .color-swatch-circle.color-swatch-circle[class~="rosa-fluor"] {
            /* Rosa Fluor */
            background: #FF3EA5;
        }

        .color-swatch-circle.color-swatch-circle[class~="rosa-fucsia-jaspeado"] {
            /* rosa fucsia jaspeado */
            background: linear-gradient(135deg, #E0218A 0% 50%, #9A9A9A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="rosa-intenso"] {
            /* Rosa intenso */
            background: #9F6C7D;
        }

        .color-swatch-circle.color-swatch-circle[class~="rosa-vintage"] {
            /* Rosa vintage */
            background: #F4A6C1;
        }

        .color-swatch-circle.color-swatch-circle[class~="rosa/-6425"] {
            /* Rosa/ 6425 */
            background: #F4A6C1;
        }

        .color-swatch-circle.color-swatch-circle[class~="rosewood"] {
            /* rosewood */
            background: #9E4A52;
        }

        .color-swatch-circle.color-swatch-circle[class~="rosso"] {
            /* Rosso */
            background: #D32F2F;
        }

        .color-swatch-circle.color-swatch-circle[class~="rosso-+-blu"] {
            /* Rosso + Blu */
            background: linear-gradient(135deg, #D32F2F 0% 50%, #1F5FBF 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="rosso-+-nero"] {
            /* Rosso + Nero */
            background: linear-gradient(135deg, #D32F2F 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="royal"] {
            /* Royal */
            background: #2948D3;
        }

        .color-swatch-circle.color-swatch-circle[class~="royal-(poliéster)"],
        .color-swatch-circle.color-swatch-circle[class~="royal-(poliester)"] {
            /* Royal (Poliéster) */
            background: #2948D3;
        }

        .color-swatch-circle.color-swatch-circle[class~="royal-blue"] {
            /* royal blue */
            background: #2948D3;
        }

        .color-swatch-circle.color-swatch-circle[class~="royal-vigore"] {
            /* Royal vigore */
            background: #2948D3;
        }

        .color-swatch-circle.color-swatch-circle[class~="royal."] {
            /* Royal. */
            background: #2948D3;
        }

        .color-swatch-circle.color-swatch-circle[class~="royal/blanco"] {
            /* Royal/Blanco */
            background: linear-gradient(135deg, #2948D3 0% 50%, #FFFFFF 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="royal/vivo-negro"] {
            /* Royal/vivo negro */
            background: linear-gradient(135deg, #2948D3 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="rp-(raspberry)"] {
            /* RP (raspberry) */
            background: #C2185B;
        }

        .color-swatch-circle.color-swatch-circle[class~="salmón"],
        .color-swatch-circle.color-swatch-circle[class~="salmon"] {
            /* Salmón */
            background: #FA8072;
        }

        .color-swatch-circle.color-swatch-circle[class~="sand"] {
            /* SAND */
            background: #D8C49A;
        }

        .color-swatch-circle.color-swatch-circle[class~="shocking-pink"] {
            /* Shocking pink */
            background: linear-gradient(135deg, #FC0FC0 0% 50%, #F4A6C1 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="silver"] {
            /* Silver */
            background: #C0C0C0;
        }

        .color-swatch-circle.color-swatch-circle[class~="sk-(sky-blue)"] {
            /* SK (sky blue) */
            background: #87CEEB;
        }

        .color-swatch-circle.color-swatch-circle[class~="skw-(sky-w)"] {
            /* SKW (SKY W) */
            background: #87CEEB;
        }

        .color-swatch-circle.color-swatch-circle[class~="sky-blue"] {
            /* sky blue */
            background: #87CEEB;
        }

        .color-swatch-circle.color-swatch-circle[class~="sl-(silver)"] {
            /* SL (silver) */
            background: #C0C0C0;
        }

        .color-swatch-circle.color-swatch-circle[class~="sole-+-blu-cina"] {
            /* Sole + Blu cina */
            background: #1F5FBF;
        }

        .color-swatch-circle.color-swatch-circle[class~="spruce"] {
            /* Spruce */
            background: #2D5A4A;
        }

        .color-swatch-circle.color-swatch-circle[class~="stone"] {
            /* Stone */
            background: #A89F91;
        }

        .color-swatch-circle.color-swatch-circle[class~="suela-morada"] {
            /* Suela morada */
            background: #6A2C91;
        }

        .color-swatch-circle.color-swatch-circle[class~="suela-naranja"] {
            /* Suela naranja */
            background: #F57C00;
        }

        .color-swatch-circle.color-swatch-circle[class~="suela-negra"] {
            /* Suela negra */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="suela-verde"] {
            /* Suela verde */
            background: #2E8B3E;
        }

        .color-swatch-circle.color-swatch-circle[class~="teja-cc1985b-31"] {
            /* Teja CC1985B 31 */
            background: #B5532A;
        }

        .color-swatch-circle.color-swatch-circle[class~="teja/-659"] {
            /* Teja/ 659 */
            background: #B5532A;
        }

        .color-swatch-circle.color-swatch-circle[class~="tejano"] {
            /* Tejano */
            background: #3B5B84;
        }

        .color-swatch-circle.color-swatch-circle[class~="tejano-claro/-837"] {
            /* Tejano Claro/ 837 */
            background: #93A5BB;
        }

        .color-swatch-circle.color-swatch-circle[class~="testa-di-moro"] {
            /* Testa di moro */
            background: #4A2C21;
        }

        .color-swatch-circle.color-swatch-circle[class~="tilo/blanco"] {
            /* TILO/BLANCO */
            background: linear-gradient(135deg, #B5C96A 0% 50%, #FFFFFF 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="toile-de-jouy-con-marino"] {
            /* Toile de Jouy con Marino */
            background: #1B2A4A;
        }

        .color-swatch-circle.color-swatch-circle[class~="toile-de-jouy-con-negro"] {
            /* Toile de Jouy con Negro */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="toile-de-jouy-con-rosa"] {
            /* Toile de Jouy con Rosa */
            background: #F4A6C1;
        }

        .color-swatch-circle.color-swatch-circle[class~="tomato"] {
            /* Tomato */
            background: #E5533D;
        }

        .color-swatch-circle.color-swatch-circle[class~="tostado"] {
            /* Tostado */
            background: #A67B5B;
        }

        .color-swatch-circle.color-swatch-circle[class~="tostado/-1414"] {
            /* Tostado/ 1414 */
            background: #A67B5B;
        }

        .color-swatch-circle.color-swatch-circle[class~="tostado/-6429"] {
            /* Tostado/ 6429 */
            background: #A67B5B;
        }

        .color-swatch-circle.color-swatch-circle[class~="tostado/-6430"] {
            /* Tostado/ 6430 */
            background: #A67B5B;
        }

        .color-swatch-circle.color-swatch-circle[class~="tostado/1415"] {
            /* Tostado/1415 */
            background: #A67B5B;
        }

        .color-swatch-circle.color-swatch-circle[class~="toul-de-jouy-negro"] {
            /* Toul de Jouy Negro */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="tropical-blue"] {
            /* tropical blue */
            background: #1F5FBF;
        }

        .color-swatch-circle.color-swatch-circle[class~="turchese"] {
            /* Turchese */
            background: #30C5C0;
        }

        .color-swatch-circle.color-swatch-circle[class~="turquesa"] {
            /* Turquesa */
            background: #30C5C0;
        }

        .color-swatch-circle.color-swatch-circle[class~="turquesa-/8820"] {
            /* Turquesa /8820 */
            background: #30C5C0;
        }

        .color-swatch-circle.color-swatch-circle[class~="turquesa-623"] {
            /* Turquesa 623 */
            background: #30C5C0;
        }

        .color-swatch-circle.color-swatch-circle[class~="turquesa-claro/gris-claro/amarillo-claro-b6951"] {
            /* Turquesa claro/Gris claro/Amarillo claro B6951 */
            background: linear-gradient(135deg, #8DDFDC 0% 33%, #C8C8C8 33% 67%, #FAE573 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="turquesa-vigore"] {
            /* Turquesa vigore */
            background: #30C5C0;
        }

        .color-swatch-circle.color-swatch-circle[class~="turquesa/-115"] {
            /* Turquesa/ 115 */
            background: #30C5C0;
        }

        .color-swatch-circle.color-swatch-circle[class~="turquesa/-b6851"] {
            /* Turquesa/ B6851 */
            background: #30C5C0;
        }

        .color-swatch-circle.color-swatch-circle[class~="turquesa/-b6910"] {
            /* Turquesa/ B6910 */
            background: #30C5C0;
        }

        .color-swatch-circle.color-swatch-circle[class~="turquesa/-b6930"] {
            /* Turquesa/ B6930 */
            background: #30C5C0;
        }

        .color-swatch-circle.color-swatch-circle[class~="turquesa/-b6950"] {
            /* Turquesa/ B6950 */
            background: #30C5C0;
        }

        .color-swatch-circle.color-swatch-circle[class~="turquesa/333"] {
            /* Turquesa/333 */
            background: #30C5C0;
        }

        .color-swatch-circle.color-swatch-circle[class~="turquesa/589"] {
            /* Turquesa/589 */
            background: #30C5C0;
        }

        .color-swatch-circle.color-swatch-circle[class~="turquesa/azafata"] {
            /* turquesa/azafata */
            background: linear-gradient(135deg, #30C5C0 0% 50%, #2A4F8F 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="turquesa/turquesa-claro"] {
            /* turquesa/turquesa claro */
            background: linear-gradient(135deg, #30C5C0 0% 50%, #8DDFDC 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="turquoise"] {
            /* Turquoise */
            background: #30C5C0;
        }

        .color-swatch-circle.color-swatch-circle[class~="vainilla"] {
            /* Vainilla */
            background: #F3E5AB;
        }

        .color-swatch-circle.color-swatch-circle[class~="vaquero"] {
            /* Vaquero */
            background: #3B5B84;
        }

        .color-swatch-circle.color-swatch-circle[class~="vaquero-+-piel"] {
            /* Vaquero + Piel */
            background: linear-gradient(135deg, #3B5B84 0% 50%, #E8C4A8 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="vaquero-claro"] {
            /* Vaquero claro */
            background: #93A5BB;
        }

        .color-swatch-circle.color-swatch-circle[class~="vaquero-negro-+-piel"] {
            /* Vaquero negro + Piel */
            background: linear-gradient(135deg, #3B5B84 0% 33%, #1A1A1A 33% 67%, #E8C4A8 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="vaquero/beige"] {
            /* Vaquero/Beige */
            background: linear-gradient(135deg, #3B5B84 0% 50%, #F5F5DC 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="verde"] {
            /* Verde */
            background: #2E8B3E;
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-(poliéster)"],
        .color-swatch-circle.color-swatch-circle[class~="verde-(poliester)"] {
            /* Verde (Poliéster) */
            background: #2E8B3E;
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-/-8262"] {
            /* Verde / 8262 */
            background: #2E8B3E;
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-/-marrón"],
        .color-swatch-circle.color-swatch-circle[class~="verde-/-marron"] {
            /* Verde / Marrón */
            background: linear-gradient(135deg, #2E8B3E 0% 50%, #6B4226 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-agua"] {
            /* Verde agua */
            background: #7FD8C8;
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-agua+verde-agua-claro"] {
            /* Verde Agua+Verde Agua Claro */
            background: #7FD8C8;
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-agua/-155"] {
            /* Verde agua/ 155 */
            background: #7FD8C8;
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-b3010"] {
            /* Verde B3010 */
            background: #2E8B3E;
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-bosque"] {
            /* Verde Bosque */
            background: #1F4D2B;
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-bosque-|-natural"] {
            /* Verde Bosque | Natural */
            background: linear-gradient(135deg, #1F4D2B 0% 50%, #EFE6D2 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-bosque-|-negro"] {
            /* Verde Bosque | Negro */
            background: linear-gradient(135deg, #1F4D2B 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-bosque-|-piel-camel-/-natural"] {
            /* Verde Bosque | Piel Camel / Natural */
            background: linear-gradient(135deg, #1F4D2B 0% 25%, #E8C4A8 25% 50%, #C19A6B 50% 75%, #EFE6D2 75% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-bosque/blanco"] {
            /* VERDE BOSQUE/BLANCO */
            background: linear-gradient(135deg, #1F4D2B 0% 50%, #FFFFFF 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-botella"] {
            /* Verde botella */
            background: #0B4F2C;
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-botella-+-amarillo-a.v."] {
            /* Verde botella + Amarillo A.V. */
            background: linear-gradient(135deg, #0B4F2C 0% 50%, #E6FF00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-caqui"] {
            /* Verde caqui */
            background: linear-gradient(135deg, #2E8B3E 0% 50%, #7A7A52 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-caqui-/-natural"] {
            /* Verde Caqui / Natural */
            background: linear-gradient(135deg, #2E8B3E 0% 33%, #7A7A52 33% 67%, #EFE6D2 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-caqui-/-negro"] {
            /* Verde Caqui / Negro */
            background: linear-gradient(135deg, #2E8B3E 0% 33%, #7A7A52 33% 67%, #1A1A1A 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-caqui-|-marrón/burdeos"],
        .color-swatch-circle.color-swatch-circle[class~="verde-caqui-|-marron/burdeos"] {
            /* Verde Caqui | Marrón/Burdeos */
            background: linear-gradient(135deg, #2E8B3E 0% 25%, #7A7A52 25% 50%, #6B4226 50% 75%, #6D1A2A 75% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-caqui-|-negro/gris"] {
            /* Verde Caqui | Negro/Gris */
            background: linear-gradient(135deg, #2E8B3E 0% 25%, #7A7A52 25% 50%, #1A1A1A 50% 75%, #8C8C8C 75% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-caza"] {
            /* Verde Caza */
            background: #2F4A2F;
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-caza-+-amarillo-a.v."] {
            /* Verde caza + Amarillo a.v. */
            background: linear-gradient(135deg, #2F4A2F 0% 50%, #E6FF00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-caza-/-negro"] {
            /* Verde Caza / Negro */
            background: linear-gradient(135deg, #2F4A2F 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-caza/-marrón"],
        .color-swatch-circle.color-swatch-circle[class~="verde-caza/-marron"] {
            /* Verde Caza/ Marrón */
            background: linear-gradient(135deg, #2F4A2F 0% 50%, #6B4226 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-caza/camuflaje-marrón"],
        .color-swatch-circle.color-swatch-circle[class~="verde-caza/camuflaje-marron"] {
            /* Verde Caza/Camuflaje Marrón · camuflaje */
            background: linear-gradient(135deg, #4B5320 0 25%, #8A7F5A 25% 50%, #3A3A2A 50% 75%, #6B7A2F 75%);
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-caza/negro"] {
            /* Verde Caza/Negro */
            background: linear-gradient(135deg, #2F4A2F 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-caza/negro/naranja-a.v"] {
            /* Verde caza/Negro/Naranja A.v */
            background: linear-gradient(135deg, #2F4A2F 0% 33%, #1A1A1A 33% 67%, #FF6A00 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-caza/verde-kaki"] {
            /* verde caza/verde kaki */
            background: linear-gradient(135deg, #2F4A2F 0% 50%, #7A7A52 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-cc1983b-28"] {
            /* Verde CC1983B 28 */
            background: #2E8B3E;
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-cc1985b-31"] {
            /* Verde CC1985B 31 */
            background: #2E8B3E;
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-claro"] {
            /* Verde claro */
            background: #8FD18A;
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-esmeralda"] {
            /* Verde esmeralda */
            background: #2A9D6F;
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-fluorecente"] {
            /* VERDE FLUORECENTE */
            background: #2E8B3E;
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-helecho"] {
            /* Verde Helecho */
            background: linear-gradient(135deg, #2E8B3E 0% 50%, #4F7942 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-hierba"] {
            /* Verde hierba */
            background: #5AA02C;
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-hoja-+-amarillo-a.v."] {
            /* Verde hoja + Amarillo A.V. */
            background: linear-gradient(135deg, #2E8B3E 0% 50%, #E6FF00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-hospital"] {
            /* Verde hospital */
            background: #5FB3A1;
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-jardín-/-amarillo-flúor"],
        .color-swatch-circle.color-swatch-circle[class~="verde-jardin-/-amarillo-fluor"] {
            /* Verde jardín / Amarillo Flúor */
            background: linear-gradient(135deg, #2E8B3E 0% 50%, #E6FF00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-jaspeado"] {
            /* verde jaspeado */
            background: linear-gradient(135deg, #2E8B3E 0% 50%, #9A9A9A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-kaki"] {
            /* Verde kaki */
            background: #7A7A52;
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-kaki/-2136"] {
            /* Verde Kaki/ 2136 */
            background: #7A7A52;
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-kaki/-2252"] {
            /* Verde Kaki/ 2252 */
            background: #7A7A52;
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-kaki/-3019"] {
            /* Verde kaki/ 3019 */
            background: #7A7A52;
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-kaki/-3022"] {
            /* Verde Kaki/ 3022 */
            background: #7A7A52;
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-kaki/-6423"] {
            /* Verde kaki/ 6423 */
            background: #7A7A52;
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-kaki/-negro"] {
            /* Verde kaki/ Negro */
            background: linear-gradient(135deg, #7A7A52 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-kaki/6424"] {
            /* Verde kaki/6424 */
            background: #7A7A52;
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-kaki/6426"] {
            /* Verde kaki/6426 */
            background: #7A7A52;
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-kaki/6427"] {
            /* Verde Kaki/6427 */
            background: #7A7A52;
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-kelly"] {
            /* Verde kelly */
            background: linear-gradient(135deg, #2E8B3E 0% 50%, #4CBB17 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-lima"] {
            /* Verde lima */
            background: #A6D608;
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-lima/-marrón"],
        .color-swatch-circle.color-swatch-circle[class~="verde-lima/-marron"] {
            /* Verde lima/ Marrón */
            background: linear-gradient(135deg, #A6D608 0% 50%, #6B4226 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-lima/negro"] {
            /* Verde Lima/Negro */
            background: linear-gradient(135deg, #A6D608 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-manzana"] {
            /* Verde manzana */
            background: #8DC63F;
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-mela"] {
            /* Verde mela */
            background: #2E8B3E;
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-mela-+-nero"] {
            /* Verde mela + Nero */
            background: linear-gradient(135deg, #2E8B3E 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-menta"] {
            /* Verde menta */
            background: #98E0C0;
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-militar"] {
            /* Verde Militar */
            background: #4B5320;
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-musgo"] {
            /* Verde musgo */
            background: #5C6B2F;
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-oliva"] {
            /* Verde oliva */
            background: #6B7A2F;
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-oliva-/-verde-bosque"] {
            /* Verde Oliva / Verde Bosque */
            background: linear-gradient(135deg, #6B7A2F 0% 50%, #1F4D2B 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-oliva+verde-topo"] {
            /* Verde Oliva+Verde Topo */
            background: linear-gradient(135deg, #6B7A2F 0% 33%, #2E8B3E 33% 67%, #8B7D6B 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-oscuro"] {
            /* Verde oscuro */
            background: #1F4D2B;
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-oscuro-+-amarillo-a.v."] {
            /* Verde oscuro + Amarillo A.V. */
            background: linear-gradient(135deg, #1F4D2B 0% 50%, #E6FF00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-oscuro-+-naranja-a.v."] {
            /* Verde oscuro + Naranja A.V. */
            background: linear-gradient(135deg, #1F4D2B 0% 50%, #FF6A00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-oscuro/-negro"] {
            /* Verde Oscuro/ Negro */
            background: linear-gradient(135deg, #1F4D2B 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-oscuro/gris-oscuro/negro"] {
            /* Verde oscuro/Gris oscuro/Negro */
            background: linear-gradient(135deg, #1F4D2B 0% 33%, #4D4D4D 33% 67%, #1A1A1A 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-petróleo"],
        .color-swatch-circle.color-swatch-circle[class~="verde-petroleo"] {
            /* Verde Petróleo */
            background: #1F5560;
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-pistacho"] {
            /* Verde pistacho */
            background: #93C572;
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-pradera"] {
            /* Verde pradera */
            background: #6AA84F;
        }

        .color-swatch-circle.color-swatch-circle[class~="verde-topo/verde-menta"] {
            /* verde topo/verde menta */
            background: linear-gradient(135deg, #2E8B3E 0% 33%, #8B7D6B 33% 67%, #98E0C0 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="verde/-108"] {
            /* Verde/ 108 */
            background: #2E8B3E;
        }

        .color-swatch-circle.color-swatch-circle[class~="verde/-659"] {
            /* Verde/ 659 */
            background: #2E8B3E;
        }

        .color-swatch-circle.color-swatch-circle[class~="verde/-negro"] {
            /* Verde/ Negro */
            background: linear-gradient(135deg, #2E8B3E 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="verde/108"] {
            /* Verde/108 */
            background: #2E8B3E;
        }

        .color-swatch-circle.color-swatch-circle[class~="verde/333"] {
            /* Verde/333 */
            background: #2E8B3E;
        }

        .color-swatch-circle.color-swatch-circle[class~="verde/589"] {
            /* Verde/589 */
            background: #2E8B3E;
        }

        .color-swatch-circle.color-swatch-circle[class~="verde/amarillo"] {
            /* Verde/Amarillo */
            background: linear-gradient(135deg, #2E8B3E 0% 50%, #F5D000 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="verde/amarillo-a.v"] {
            /* Verde/Amarillo A.V */
            background: linear-gradient(135deg, #2E8B3E 0% 50%, #E6FF00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="verde/amarillo-fluor"] {
            /* VERDE/AMARILLO FLUOR */
            background: linear-gradient(135deg, #2E8B3E 0% 50%, #E6FF00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="verde/beige"] {
            /* Verde/Beige */
            background: linear-gradient(135deg, #2E8B3E 0% 50%, #F5F5DC 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="verde/bosque-blanco"] {
            /* VERDE/BOSQUE BLANCO */
            background: linear-gradient(135deg, #2E8B3E 0% 33%, #1F4D2B 33% 67%, #FFFFFF 67% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="verde/marino"] {
            /* Verde/Marino */
            background: linear-gradient(135deg, #2E8B3E 0% 50%, #1B2A4A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="verde/marron"] {
            /* Verde/Marron */
            background: linear-gradient(135deg, #2E8B3E 0% 50%, #6B4226 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="verde/naranja-a.v"] {
            /* Verde/Naranja A.v */
            background: linear-gradient(135deg, #2E8B3E 0% 50%, #FF6A00 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="verde/negro"] {
            /* Verde/Negro */
            background: linear-gradient(135deg, #2E8B3E 0% 50%, #1A1A1A 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="verde/rojo"] {
            /* Verde/Rojo */
            background: linear-gradient(135deg, #2E8B3E 0% 50%, #D32F2F 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="verde/verde-caza"] {
            /* Verde/Verde Caza */
            background: linear-gradient(135deg, #2E8B3E 0% 50%, #2F4A2F 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="verde/verde-pistacho"] {
            /* Verde/Verde pistacho */
            background: linear-gradient(135deg, #2E8B3E 0% 50%, #93C572 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="verdone"] {
            /* Verdone */
            background: #2F5D3A;
        }

        .color-swatch-circle.color-swatch-circle[class~="vino"] {
            /* Vino */
            background: #6D1A2A;
        }

        .color-swatch-circle.color-swatch-circle[class~="violeta"] {
            /* Violeta */
            background: #7F3FBF;
        }

        .color-swatch-circle.color-swatch-circle[class~="violeta--dance"] {
            /* Violeta- Dance */
            background: #7F3FBF;
        }

        .color-swatch-circle.color-swatch-circle[class~="violeta/-dance-plus"] {
            /* Violeta/ Dance Plus */
            background: #7F3FBF;
        }

        .color-swatch-circle.color-swatch-circle[class~="vison"] {
            /* Vison */
            background: #8F7F6F;
        }

        .color-swatch-circle.color-swatch-circle[class~="vison/-6423"] {
            /* Vison/ 6423 */
            background: #8F7F6F;
        }

        .color-swatch-circle.color-swatch-circle[class~="vison/6424"] {
            /* Vison/6424 */
            background: #8F7F6F;
        }

        .color-swatch-circle.color-swatch-circle[class~="vison/6426"] {
            /* Vison/6426 */
            background: #8F7F6F;
        }

        .color-swatch-circle.color-swatch-circle[class~="vivo-azul"] {
            /* Vivo Azul */
            background: #1F5FBF;
        }

        .color-swatch-circle.color-swatch-circle[class~="vivo-granate"] {
            /* Vivo Granate */
            background: #7B1E2B;
        }

        .color-swatch-circle.color-swatch-circle[class~="vivo-negro"] {
            /* Vivo Negro */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="vivo-verde"] {
            /* Vivo Verde */
            background: #4CFF00;
        }

        .color-swatch-circle.color-swatch-circle[class~="vórtice-blanco"],
        .color-swatch-circle.color-swatch-circle[class~="vortice-blanco"] {
            /* Vórtice blanco */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="vórtice-negro"],
        .color-swatch-circle.color-swatch-circle[class~="vortice-negro"] {
            /* Vórtice negro */
            background: #1A1A1A;
        }

        .color-swatch-circle.color-swatch-circle[class~="wh-(white)"] {
            /* WH (white) */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="white-best"] {
            /* White best */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="whw-(white-w)"] {
            /* WHW (WHITE W) */
            background: #FFFFFF;
        }

        .color-swatch-circle.color-swatch-circle[class~="wine"] {
            /* Wine */
            background: #6D1A2A;
        }

        .color-swatch-circle.color-swatch-circle[class~="wine-/-600005"] {
            /* Wine / 600005 */
            background: #6D1A2A;
        }

        .color-swatch-circle.color-swatch-circle[class~="wine-/-610005"] {
            /* Wine / 610005 */
            background: #6D1A2A;
        }

        .color-swatch-circle.color-swatch-circle[class~="wine-yellow"] {
            /* wine yellow */
            background: linear-gradient(135deg, #6D1A2A 0% 50%, #F5D000 50% 100%);
        }

        .color-swatch-circle.color-swatch-circle[class~="zafiro/-834"] {
            /* Zafiro/ 834 */
            background: #0F52BA;
        }

        .color-swatch-circle.color-swatch-circle[class~="zc-(zinc)"] {
            /* ZC (zinc) */
            background: #8A8F94;
        }

        /* ============================================================
   ESTAMPADOS / NOMBRES SIN COLOR RECONOCIBLE
   Llevan un relleno multicolor genérico. Revisa y pon el color o
   una imagen (background: url(...)) si lo prefieres.
   ============================================================ */
        .color-swatch-circle.color-swatch-circle[class~="0036h"] {
            /* 0036H · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="0037h"] {
            /* 0037H · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="0038h"] {
            /* 0038H · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="0041h"] {
            /* 0041H · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="0044h"] {
            /* 0044H · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="0046h"] {
            /* 0046H · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="0047h"] {
            /* 0047H · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="0049h"] {
            /* 0049H · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="0051h"] {
            /* 0051H · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="0052h"] {
            /* 0052H · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="0063h"] {
            /* 0063H · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="01a---utencilios"] {
            /* 01A - Utencilios · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="02a---fantasy"] {
            /* 02A - Fantasy · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="066-c-doggie"] {
            /* 066-C Doggie · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="079-c-benji"] {
            /* 079-C Benji · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="080-c-health"] {
            /* 080-C Health · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="081-c-earth"] {
            /* 081-C Earth · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="08a---spezie"] {
            /* 08A - Spezie · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="10a---flames"] {
            /* 10A - Flames · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="11901031-gatos"] {
            /* 11901031 Gatos · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="11901032-rayas"] {
            /* 11901032 Rayas · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="11901035-corazón"],
        .color-swatch-circle.color-swatch-circle[class~="11901035-corazon"] {
            /* 11901035 Corazón · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="11901037-pajaritos"] {
            /* 11901037 Pajaritos · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="11901038-figuras"] {
            /* 11901038 Figuras · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="15a---chen-da"] {
            /* 15A - Chen-Da · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="19a---jap"] {
            /* 19A - Jap · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="20a---skulls"] {
            /* 20A - Skulls · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="21a---square"] {
            /* 21A - Square · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="2874-aprendiendo"] {
            /* 2874 Aprendiendo · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="2875-guante"] {
            /* 2875 Guante · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="2876-fonendo"] {
            /* 2876 Fonendo · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="2877-sonrisa"] {
            /* 2877 Sonrisa · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="2878-woof"] {
            /* 2878 Woof · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="2879-cats"] {
            /* 2879 Cats · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="2881-molares"] {
            /* 2881 Molares · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="2882-estrellas"] {
            /* 2882 Estrellas · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="2884-corazón"],
        .color-swatch-circle.color-swatch-circle[class~="2884-corazon"] {
            /* 2884 Corazón · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="2885-pet-shop"] {
            /* 2885 Pet Shop · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="2886-flor-arcoiris"] {
            /* 2886 Flor Arcoiris · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="2887-hojas"] {
            /* 2887 Hojas · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="2888-ramas"] {
            /* 2888 Ramas · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="2889-incisivo"] {
            /* 2889 Incisivo · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="2891-kukutoros"] {
            /* 2891 KukuToros · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="2892-niños"],
        .color-swatch-circle.color-swatch-circle[class~="2892-ninos"] {
            /* 2892 Niños · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="2893-worry"] {
            /* 2893 Worry · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="2898-kuku-médicos"],
        .color-swatch-circle.color-swatch-circle[class~="2898-kuku-medicos"] {
            /* 2898 Kuku Médicos · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="2899-kuku-corazones"] {
            /* 2899 Kuku Corazones · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="2924---deseo"] {
            /* 2924 - DESEO · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="2936---stickers"] {
            /* 2936 - STICKERS · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="2991---jersey-renos"] {
            /* 2991 - Jersey Renos · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="2992---regalos-navidad"] {
            /* 2992 - Regalos Navidad · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="29a---pepper"] {
            /* 29A - Pepper · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="32a---geko"] {
            /* 32A - Geko · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="33a---dino"] {
            /* 33A - Dino · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="35a---color-skulls"] {
            /* 35A - Color Skulls · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="36a---sweets"] {
            /* 36A - Sweets · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="37a---puppies"] {
            /* 37A - Puppies · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="39a---hearts"] {
            /* 39A - Hearts · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="4062-arcoiris"] {
            /* 4062 Arcoiris · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="40a---ibiscus"] {
            /* 40A - Ibiscus · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="4104-huevos-fritos"] {
            /* 4104 Huevos Fritos · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="4111-tapiz"] {
            /* 4111 Tapiz · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="4112-tattoo"] {
            /* 4112 Tattoo · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="4116-coco"] {
            /* 4116 Coco · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="43a---pop-art"] {
            /* 43A - Pop Art · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="44a---graphic"] {
            /* 44A - Graphic · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="45a---bon-bon"] {
            /* 45A - Bon Bon · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="464-colored-pieces-kids-iv"] {
            /* 464 Colored Pieces Kids IV · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="47a---peace-and-love"] {
            /* 47A - Peace And Love · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="48a---mexico"] {
            /* 48A - Mexico · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="50a---daisy"] {
            /* 50A - Daisy · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="5111-carpas"] {
            /* 5111 Carpas · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="5112-gambas"] {
            /* 5112 Gambas · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="5113-iconos"] {
            /* 5113 Iconos · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="5114-sabor"] {
            /* 5114 Sabor · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="5115-ecuación"],
        .color-swatch-circle.color-swatch-circle[class~="5115-ecuacion"] {
            /* 5115 Ecuación · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="5116-fogón"],
        .color-swatch-circle.color-swatch-circle[class~="5116-fogon"] {
            /* 5116 Fogón · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="5117-llamas"] {
            /* 5117 Llamas · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="5118-mezclum"] {
            /* 5118 Mezclum · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="5121-kitchen"] {
            /* 5121 Kitchen · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="5127-cleaver"] {
            /* 5127 Cleaver · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="5146"] {
            /* 5146 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="5147"] {
            /* 5147 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="5149--multicolor"] {
            /* 5149 -multicolor · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="5151---estrellas"] {
            /* 5151 - estrellas · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="5152---estrellas"] {
            /* 5152 - estrellas · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="5153---pincelada"] {
            /* 5153 - pincelada · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="5154-mix-méxico"],
        .color-swatch-circle.color-swatch-circle[class~="5154-mix-mexico"] {
            /* 5154 Mix México · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="51a---shark"] {
            /* 51A - Shark · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="52a---gear"] {
            /* 52A - Gear · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="625---raya-diplomatica"] {
            /* 625 - RAYA DIPLOMATICA · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="72007044-ffp2-r-ciencia"] {
            /* 72007044 FFP2-R Ciencia · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="72007058-arcoiris"] {
            /* 72007058 Arcoiris · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="72007064-colegio"] {
            /* 72007064 Colegio · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="72007064-ffp2-r-colegio"] {
            /* 72007064 FFP2-R Colegio · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="72007103-texas"] {
            /* 72007103 Texas · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="72007104-ffp2-r-médicos"],
        .color-swatch-circle.color-swatch-circle[class~="72007104-ffp2-r-medicos"] {
            /* 72007104 FFP2-R Médicos · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="72007106-pixel"] {
            /* 72007106 Pixel · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="72007109-campo"] {
            /* 72007109 Campo · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="72007110-ffp2-r-colores"] {
            /* 72007110 FFP2-R Colores · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="72007117-6-a-10-años"],
        .color-swatch-circle.color-swatch-circle[class~="72007117-6-a-10-anos"] {
            /* 72007117 6 a 10 años · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="72007119-2-a-5-años"],
        .color-swatch-circle.color-swatch-circle[class~="72007119-2-a-5-anos"] {
            /* 72007119 2 a 5 años · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="72007121-mandala-6-10-años"],
        .color-swatch-circle.color-swatch-circle[class~="72007121-mandala-6-10-anos"] {
            /* 72007121 Mandala 6-10 años · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="72007122-6-a-10-años"],
        .color-swatch-circle.color-swatch-circle[class~="72007122-6-a-10-anos"] {
            /* 72007122 6 a 10 años · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="72007124-6-a-10-años"],
        .color-swatch-circle.color-swatch-circle[class~="72007124-6-a-10-anos"] {
            /* 72007124 6 a 10 años · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="72007125-ffp2-r-mandalas"] {
            /* 72007125 FFP2-R Mandalas · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="72007128-ffp2-r-tijera"] {
            /* 72007128 FFP2-R Tijera · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="72007129--r-mejicano"] {
            /* 72007129 -R Mejicano · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="738"] {
            /* 738 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="775"] {
            /* 775 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="78-rosetón"],
        .color-swatch-circle.color-swatch-circle[class~="78-roseton"] {
            /* 78 Rosetón · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="abc"] {
            /* ABC · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="alemania"] {
            /* Alemania · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="alfabeto"] {
            /* Alfabeto · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="america-/-610011"] {
            /* America / 610011 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="americana"] {
            /* Americana · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="animales"] {
            /* Animales · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="austria"] {
            /* Austria · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="b9850"] {
            /* B9850 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="b9851"] {
            /* B9851 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="b9852"] {
            /* B9852 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="b9853"] {
            /* B9853 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="b9854"] {
            /* B9854 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="b9855"] {
            /* B9855 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="b9856"] {
            /* B9856 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="b9857"] {
            /* B9857 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="baltimora-(poliéster)"],
        .color-swatch-circle.color-swatch-circle[class~="baltimora-(poliester)"] {
            /* Baltimora (Poliéster) · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="bon-bon"] {
            /* Bon bon · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="bon-bon-/-600014"] {
            /* Bon Bon / 600014 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/-203"] {
            /* C/ 203 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/-204"] {
            /* C/ 204 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/-206"] {
            /* C/ 206 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/-207"] {
            /* C/ 207 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/-208"] {
            /* C/ 208 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/-209"] {
            /* C/ 209 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/-212"] {
            /* C/ 212 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/-2849-estetoscopio"] {
            /* C/ 2849 Estetoscopio · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/-2851-moleculas"] {
            /* C/ 2851 Moleculas · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/-2861"] {
            /* C/ 2861 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/-3502149a"] {
            /* C/ 3502149A · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/-4101-puerros"] {
            /* C/ 4101 Puerros · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/-4113"] {
            /* C/ 4113 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/-4116"] {
            /* C/ 4116 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/-804"] {
            /* C/ 804 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/112-rayas"] {
            /* C/112 Rayas · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/117-rombos"] {
            /* C/117 Rombos · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/223"] {
            /* C/223 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2820-dientes"] {
            /* C/2820 Dientes · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2820-muelas"] {
            /* C/2820 Muelas · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2821-juguetes"] {
            /* C/2821 Juguetes · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2822-círculos"],
        .color-swatch-circle.color-swatch-circle[class~="c/2822-circulos"] {
            /* C/2822 Círculos · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2823-mascotas"] {
            /* C/2823 Mascotas · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2824-flores"] {
            /* C/2824 Flores · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2825-organos"] {
            /* C/2825 Organos · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2825-pulmón"],
        .color-swatch-circle.color-swatch-circle[class~="c/2825-pulmon"] {
            /* C/2825 Pulmón · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2826-globos"] {
            /* C/2826 Globos · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2827-plumas"] {
            /* C/2827 Plumas · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2828-monos"] {
            /* C/2828 Monos · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2829-bocas"] {
            /* C/2829 Bocas · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2830-manos"] {
            /* C/2830 Manos · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2830-manos-y-pies"] {
            /* C/2830 Manos y Pies · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2830-señales"],
        .color-swatch-circle.color-swatch-circle[class~="c/2830-senales"] {
            /* C/2830 Señales · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2831-insecto"] {
            /* C/2831 Insecto · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2831-mariquitas"] {
            /* C/2831 Mariquitas · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2832-caritas"] {
            /* C/2832 Caritas · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2832-focas"] {
            /* C/2832 Focas · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2833-lazos"] {
            /* C/2833 Lazos · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2835-monstruos"] {
            /* C/2835 Monstruos · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2836-pinturas"] {
            /* C/2836 Pinturas · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2837-animal-print"] {
            /* C/2837 Animal Print · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2838-comic"] {
            /* C/2838 Comic · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2839-espiral"] {
            /* C/2839 Espiral · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2840-grecas"] {
            /* C/2840 Grecas · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2840-hippie"] {
            /* C/2840 Hippie · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2840-mariposas"] {
            /* C/2840 Mariposas · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2841-huellas"] {
            /* C/2841 Huellas · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2841-pisadas"] {
            /* C/2841 Pisadas · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2842-huellas"] {
            /* C/2842 Huellas · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2843-estrellas"] {
            /* C/2843 Estrellas · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2844-cruces"] {
            /* C/2844 Cruces · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2845-molares"] {
            /* C/2845 Molares · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2845-muelas"] {
            /* C/2845 Muelas · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2846-dientes"] {
            /* C/2846 Dientes · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2848-color"] {
            /* C/2848 Color · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2849-médico"],
        .color-swatch-circle.color-swatch-circle[class~="c/2849-medico"] {
            /* C/2849 Médico · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2849-termómetro"],
        .color-swatch-circle.color-swatch-circle[class~="c/2849-termometro"] {
            /* C/2849 Termómetro · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2851-formula"] {
            /* C/2851 Formula · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2851-h2o2"] {
            /* C/2851 H2O2 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2852-dentist"] {
            /* C/2852 Dentist · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2852-dentistas"] {
            /* C/2852 Dentistas · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2853-vespas"] {
            /* C/2853 Vespas · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2854-zapatillas"] {
            /* C/2854 Zapatillas · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2855-cardio"] {
            /* C/2855 Cardio · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2855-medicina"] {
            /* C/2855 Medicina · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2855-salud"] {
            /* C/2855 Salud · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2857-animales"] {
            /* C/2857 Animales · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2857-animals"] {
            /* C/2857 Animals · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2861-ovejas"] {
            /* C/2861 Ovejas · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2862"] {
            /* C/2862 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2862-gatos"] {
            /* C/2862 Gatos · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2862-vets"] {
            /* C/2862 Vets · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2863-amor"] {
            /* C/2863 Amor · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2863-corazón"],
        .color-swatch-circle.color-swatch-circle[class~="c/2863-corazon"] {
            /* C/2863 Corazón · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2864-granja"] {
            /* C/2864 Granja · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2864-pollitos"] {
            /* C/2864 Pollitos · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2865-calaveras"] {
            /* C/2865 Calaveras · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/2865-huesos"] {
            /* C/2865 Huesos · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/4101"] {
            /* C/4101 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/4102"] {
            /* C/4102 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/4102-cuberteria"] {
            /* C/4102 Cuberteria · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/4103"] {
            /* C/4103 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/4104"] {
            /* C/4104 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/4104-huevos-fritos"] {
            /* C/4104 Huevos Fritos · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/4105"] {
            /* C/4105 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/4105-sonrisas"] {
            /* C/4105 Sonrisas · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/4106"] {
            /* C/4106 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/4106-mosaico"] {
            /* C/4106 Mosaico · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/4107"] {
            /* C/4107 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/4107-flechas"] {
            /* C/4107 Flechas · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/4108"] {
            /* C/4108 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/4108-verduras"] {
            /* C/4108 Verduras · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/4109"] {
            /* C/4109 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/4111"] {
            /* C/4111 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/4111-tapiz"] {
            /* C/4111 Tapiz · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/4454-estampado"] {
            /* C/4454 Estampado · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/749"] {
            /* C/749 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/775"] {
            /* C/775 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/778"] {
            /* C/778 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/779-pasteles"] {
            /* C/779 Pasteles · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/804"] {
            /* C/804 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/888"] {
            /* C/888 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/950"] {
            /* C/950 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/951"] {
            /* C/951 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c/953"] {
            /* C/953 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="c2848/-colorido"] {
            /* C2848/ Colorido · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="caperucita"] {
            /* Caperucita · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="cc1981b-28"] {
            /* CC1981B 28 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="color-niños"],
        .color-swatch-circle.color-swatch-circle[class~="color-ninos"] {
            /* COLOR NIÑOS · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="colores"] {
            /* Colores · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="comic"] {
            /* Comic · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="conejo"] {
            /* Conejo · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="convoy"] {
            /* Convoy · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="corales"] {
            /* Corales · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="corola"] {
            /* COROLA · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="crayon"] {
            /* CRAYON · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="cuadros"] {
            /* Cuadros · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="cuba"] {
            /* CUBA · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="daisy-/-600014"] {
            /* Daisy / 600014 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="dentik"] {
            /* DENTIK · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="deseo"] {
            /* DESEO · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="dino"] {
            /* Dino · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="dinosaurios"] {
            /* Dinosaurios · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="doctor"] {
            /* Doctor · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="dogs-&-cats"] {
            /* Dogs & Cats · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="emoji"] {
            /* EMOJI · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="enfermera"] {
            /* Enfermera · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="engranaje/-1012152a"] {
            /* Engranaje/ 1012152A · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="engranaje/-2029152a"] {
            /* Engranaje/ 2029152A · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="engranaje/-7000152a"] {
            /* Engranaje/ 7000152A · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="españa"],
        .color-swatch-circle.color-swatch-circle[class~="espana"] {
            /* España · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="estampada/-1012151a"] {
            /* Estampada/ 1012151A · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="estampada/-2029151a"] {
            /* Estampada/ 2029151A · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="estampado"] {
            /* Estampado · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="estampado-banderas"] {
            /* ESTAMPADO BANDERAS · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="estampado-circulos"] {
            /* Estampado circulos · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="estampado-dental"] {
            /* Estampado dental · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="estampado-engranaje/7002152a"] {
            /* Estampado Engranaje/7002152A · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="estampado-lio"] {
            /* Estampado Lio · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="estampado-lunares"] {
            /* Estampado Lunares · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="estampado-tiburón/-7002151a"],
        .color-swatch-circle.color-swatch-circle[class~="estampado-tiburon/-7002151a"] {
            /* Estampado Tiburón/ 7002151A · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="estampado/-2029150a"] {
            /* Estampado/ 2029150A · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="estampado/-7002150a"] {
            /* Estampado/ 7002150A · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="fantasy"] {
            /* Fantasy · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="flames"] {
            /* Flames · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="flores"] {
            /* Flores · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="flores/-1012150a"] {
            /* Flores/ 1012150A · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="flores/-7002150a"] {
            /* Flores/ 7002150A · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="flores/7000150a"] {
            /* Flores/7000150A · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="france-/-610010"] {
            /* France / 610010 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="francia"] {
            /* Francia · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="gales/-775"] {
            /* Gales/ 775 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="gatos"] {
            /* Gatos · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="geko"] {
            /* Geko · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="graphic"] {
            /* Graphic · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="graphic-/600014"] {
            /* Graphic /600014 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="hada"] {
            /* Hada · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="hadas-y-cupcakes"] {
            /* Hadas y cupcakes · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="hearts"] {
            /* Hearts · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="helio"] {
            /* HELIO · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="hibiscus"] {
            /* Hibiscus · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="ibicus"] {
            /* Ibicus · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="italia"] {
            /* Italia · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="jap"] {
            /* Jap · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="kalinda"] {
            /* KALINDA · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="kingsley"] {
            /* Kingsley · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="langosta"] {
            /* Langosta · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="lincoln-(poliéster)"],
        .color-swatch-circle.color-swatch-circle[class~="lincoln-(poliester)"] {
            /* Lincoln (Poliéster) · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="liverpool-(poliéster)"],
        .color-swatch-circle.color-swatch-circle[class~="liverpool-(poliester)"] {
            /* Liverpool (Poliéster) · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="londra"] {
            /* Londra · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="lord"] {
            /* Lord · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="love"] {
            /* Love · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="m850"] {
            /* M850 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="m851"] {
            /* M851 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="m852"] {
            /* M852 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="m853"] {
            /* M853 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="m854"] {
            /* M854 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="m855"] {
            /* M855 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="m856"] {
            /* M856 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="m857"] {
            /* M857 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="mariposas"] {
            /* Mariposas · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="medicina"] {
            /* Medicina · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="médicos"],
        .color-swatch-circle.color-swatch-circle[class~="medicos"] {
            /* Médicos · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="monstruos"] {
            /* Monstruos · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="mouse"] {
            /* Mouse · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="muñecas"],
        .color-swatch-circle.color-swatch-circle[class~="munecas"] {
            /* Muñecas · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="neuronal"] {
            /* NEURONAL · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="new-italy"] {
            /* New italy · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="new-york"] {
            /* New York · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="oporto"] {
            /* Oporto · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="optol"] {
            /* Optol · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="orbis"] {
            /* ORBIS · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="ositos"] {
            /* Ositos · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="owls"] {
            /* Owls · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="peces/-7000151a"] {
            /* Peces/ 7000151A · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="pepper"] {
            /* Pepper · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="perez"] {
            /* PEREZ · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="pirata-fluor"] {
            /* Pirata Fluor · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="pisadas"] {
            /* PISADAS · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="polipiel"] {
            /* Polipiel · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="pop-animals"] {
            /* Pop Animals · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="pop-art"] {
            /* Pop art · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="pop-art-/-600014"] {
            /* Pop Art / 600014 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="pop-flower"] {
            /* Pop flower · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="porto"] {
            /* PORTO · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="primavera"] {
            /* Primavera · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="puppies"] {
            /* Puppies · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="quadretti"] {
            /* Quadretti · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="quiet"] {
            /* Quiet · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="ronrone"] {
            /* RONRONE · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="roseton"] {
            /* Roseton · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="roseton-vigore"] {
            /* Roseton vigore · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="s048"] {
            /* S048 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="s049"] {
            /* S049 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="s051"] {
            /* S051 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="sad"] {
            /* Sad · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="salud"] {
            /* Salud · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="san-francisco"] {
            /* San Francisco · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="satin"] {
            /* Satin · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="saylor-new"] {
            /* Saylor New · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="scacchi"] {
            /* Scacchi · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="sir"] {
            /* Sir · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="sir-/-610005"] {
            /* Sir / 610005 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="sir/-600005"] {
            /* Sir/ 600005 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="skulls"] {
            /* Skulls · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="smile"] {
            /* Smile · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="solar"] {
            /* Solar · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="sole"] {
            /* Sole · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="spezie"] {
            /* Spezie · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="spezie-/-600014"] {
            /* Spezie / 600014 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="square"] {
            /* Square · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="stars"] {
            /* STARS · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="strasburgo"] {
            /* Strasburgo · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="sweet"] {
            /* Sweet · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="tartan"] {
            /* Tartan · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="tea"] {
            /* tea · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="tea-mix"] {
            /* Tea Mix · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="teckel"] {
            /* TECKEL · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="tijera"] {
            /* Tijera · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="tortuga"] {
            /* Tortuga · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="toscana"] {
            /* TOSCANA · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="tropical"] {
            /* Tropical · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="tucanes"] {
            /* Tucanes · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="tulipanes"] {
            /* TULIPANES · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="usa"] {
            /* Usa · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="vigore"] {
            /* Vigore · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="viso/6424"] {
            /* Viso/6424 · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="vital"] {
            /* VITAL · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="wild"] {
            /* Wild · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="ying-yang"] {
            /* Ying yang · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }

        .color-swatch-circle.color-swatch-circle[class~="zoo"] {
            /* Zoo · revisar */
            background: conic-gradient(#E0218A, #F5D000, #2E8B3E, #1F5FBF, #E0218A);
        }
</style>

    {literal}
    <script>
    (function () {
        if (window.cpaPriceUpdaterV2) { return; }
        window.cpaPriceUpdaterV2 = true;

        var cachedMap = null;
        function getMap() {
            var w = document.querySelector('.custom-attributes-wrapper[data-cpa-combinations]');
            if (w) {
                try { cachedMap = JSON.parse(w.getAttribute('data-cpa-combinations')); } catch (e) {}
            }
            return cachedMap;
        }

        /* Combinación que coincide con los radios marcados */
        function findSelectedIpa(map) {
            var checked = [];
            document.querySelectorAll('.custom-attributes-wrapper .input-variant-selector:checked').forEach(function (i) {
                checked.push(parseInt(i.value, 10));
            });
            if (!checked.length) { return null; }
            for (var ipa in map) {
                var attrs = map[ipa].attributes || [];
                if (attrs.length === checked.length && checked.every(function (a) { return attrs.indexOf(a) !== -1; })) {
                    return ipa;
                }
            }
            return null;
        }

        function setText(el, txt) {
            if (el && el.textContent.trim() !== txt.trim()) { el.textContent = txt; }
        }

        /* Pone en el bloque de precio el de la combinación marcada (solo toca lo que esté mal) */
        function applyPrice() {
            var map = getMap();
            if (!map) { return; }
            var ipa = findSelectedIpa(map);
            if (!ipa || !map[ipa]) { return; }
            document.querySelectorAll('[data-az-price-vat]').forEach(function (widget) {
                if (widget.getAttribute('data-product-attribute-id') !== ipa) {
                    widget.setAttribute('data-product-attribute-id', ipa);
                }
                setText(widget.querySelector('[data-az-price-incl]'), map[ipa].incl);
                setText(widget.querySelector('[data-az-price-excl]'), map[ipa].excl);
                if (widget.classList.contains('is-updating')) { widget.classList.remove('is-updating'); }
            });
        }

        /* Agrupa varias llamadas en una por fotograma */
        var pending = false;
        function schedule() {
            if (pending) { return; }
            pending = true;
            (window.requestAnimationFrame || setTimeout)(function () {
                pending = false;
                applyPrice();
            });
        }

        /* Al pulsar una variación */
        document.addEventListener('change', function (e) {
            if (e.target && e.target.classList && e.target.classList.contains('input-variant-selector')) {
                schedule();
            }
        });

        /* Creative Elements y el script del tema vuelven a pintar el precio con la combinación
           por defecto tras el refresco AJAX: se vigila el DOM y se corrige cada vez que pase. */
        function startObserver() {
            if (!window.MutationObserver || !document.body) { return; }
            new MutationObserver(function (mutations) {
                for (var k = 0; k < mutations.length; k++) {
                    var t = mutations[k].target;
                    var el = t && t.nodeType === 3 ? t.parentNode : t;
                    if (!el || !el.closest) { continue; }
                    if (el.closest('[data-az-price-vat]') || el.querySelector('[data-az-price-vat], .custom-attributes-wrapper')) {
                        schedule();
                        return;
                    }
                }
            }).observe(document.body, { childList: true, subtree: true, characterData: true, attributes: true, attributeFilter: ['data-product-attribute-id', 'class'] });
            schedule();
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', startObserver);
        } else {
            startObserver();
        }
    })();
    </script>
    {/literal}
{/if}
