<?php
/*
 * File name: validation.php
 * Last modified: 2021.04.14 at 06:43:59
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2021
 */

return [
    /*
    |--------------------------------------------------------------------------
    | Validation Language Lines
    |--------------------------------------------------------------------------
    |
    | The following language lines contain the default error messages used by
    | the validator class. Some of these rules have multiple versions such
    | as the size rules. Feel free to tweak each of these messages.
    |
    */

    'accepted' => 'O campo :attribute deverÃƒÂ¡ ser aceite.',
    'active_url' => 'O campo :attribute nÃƒÂ£o contÃƒÂ©m um URL vÃƒÂ¡lido.',
    'after' => 'O campo :attribute deverÃƒÂ¡ conter uma data posterior a :date.',
    'after_or_equal' => 'O campo :attribute deverÃƒÂ¡ conter uma data posterior ou igual a :date.',
    'alpha' => 'O campo :attribute deverÃƒÂ¡ conter apenas letras.',
    'alpha_dash' => 'O campo :attribute deverÃƒÂ¡ conter apenas letras, nÃƒÂºmeros e traÃƒÂ§os.',
    'alpha_num' => 'O campo :attribute deverÃƒÂ¡ conter apenas letras e nÃƒÂºmeros .',
    'array' => 'O campo :attribute deverÃƒÂ¡ conter uma coleÃƒÂ§ÃƒÂ£o de elementos.',
    'before' => 'O campo :attribute deverÃƒÂ¡ conter uma data anterior a :date.',
    'before_or_equal' => 'O Campo :attribute deverÃƒÂ¡ conter uma data anterior ou igual a :date.',
    'between' => [
        'numeric' => 'O campo :attribute deverÃƒÂ¡ ter um valor entre :min - :max.',
        'file' => 'O campo :attribute deverÃƒÂ¡ ter um tamanho entre :min - :max kilobytes.',
        'string' => 'O campo :attribute deverÃƒÂ¡ conter entre :min - :max caracteres.',
        'array' => 'O campo :attribute deverÃƒÂ¡ conter entre :min - :max elementos.',
    ],
    'boolean' => 'O campo :attribute deverÃƒÂ¡ conter o valor verdadeiro ou falso.',
    'confirmed' => 'A confirmaÃƒÂ§ÃƒÂ£o para o campo :attribute nÃƒÂ£o coincide.',
    'date' => 'O campo :attribute nÃƒÂ£o contÃƒÂ©m uma data vÃƒÂ¡lida.',
    'date_equals' => 'O campo :attribute tem de ser uma data igual a :date.',
    'date_format' => 'A data indicada para o campo :attribute nÃƒÂ£o respeita o formato :format.',
    'different' => 'Os campos :attribute e :other deverÃƒÂ£o conter valores diferentes.',
    'digits' => 'O campo :attribute deverÃƒÂ¡ conter :digits caracteres.',
    'digits_between' => 'O campo :attribute deverÃƒÂ¡ conter entre :min a :max caracteres.',
    'dimensions' => 'O campo :attribute deverÃƒÂ¡ conter uma dimensÃƒÂ£o de imagem vÃƒÂ¡lida.',
    'distinct' => 'O campo :attribute contÃƒÂ©m um valor duplicado.',
    'email' => 'O campo :attribute nÃƒÂ£o contÃƒÂ©m um endereÃƒÂ§o de correio eletrÃƒÂ³nico vÃƒÂ¡lido.',
    'ends_with' => 'O campo :attribute deverÃƒÂ¡ terminar com : :values.',
    'exists' => 'O valor selecionado para o campo :attribute ÃƒÂ© invÃƒÂ¡lido.',
    'file' => 'O campo :attribute deverÃƒÂ¡ conter um ficheiro.',
    'filled' => 'Ãƒâ€° obrigatÃƒÂ³ria a indicaÃƒÂ§ÃƒÂ£o de um valor para o campo :attribute.',
    'gt' => [
        'numeric' => 'O campo :attribute tem de ser maior do que :value.',
        'file' => 'O campo :attribute tem de ter mais de :value quilobytes.',
        'string' => 'O campo :attribute tem de ter mais de :value caracteres.',
        'array' => 'O campo :attribute tem de ter mais de :value itens.',
    ],
    'gte' => [
        'numeric' => 'O campo :attribute tem de ser maior ou igual a :value.',
        'file' => 'O campo :attribute tem de ter :value quilobytes ou mais.',
        'string' => 'O campo :attribute tem de ter :value caracteres ou mais.',
        'array' => 'O campo :attribute tem de ter :value itens ou mais.',
    ],
    'image' => 'O campo :attribute deverÃƒÂ¡ conter uma imagem.',
    'in' => 'O campo :attribute nÃƒÂ£o contÃƒÂ©m um valor vÃƒÂ¡lido.',
    'in_array' => 'O campo :attribute nÃƒÂ£o existe em :other.',
    'integer' => 'O campo :attribute deverÃƒÂ¡ conter um nÃƒÂºmero inteiro.',
    'ip' => 'O campo :attribute deverÃƒÂ¡ conter um IP vÃƒÂ¡lido.',
    'ipv4' => 'O campo :attribute deverÃƒÂ¡ conter um IPv4 vÃƒÂ¡lido.',
    'ipv6' => 'O campo :attribute deverÃƒÂ¡ conter um IPv6 vÃƒÂ¡lido.',
    'json' => 'O campo :attribute deverÃƒÂ¡ conter um texto JSON vÃƒÂ¡lido.',
    'lt' => [
        'numeric' => 'O campo :attribute tem de ser inferior a :value.',
        'file' => 'O campo :attribute tem de ter menos de :value quilobytes.',
        'string' => 'O campo :attribute tem de ter menos de :value caracteres.',
        'array' => 'O campo :attribute tem de ter menos de :value itens.',
    ],
    'lte' => [
        'numeric' => 'O campo :attribute tem de ser inferior ou igual a :value.',
        'file' => 'O campo :attribute tem de ter :value quilobytes ou menos.',
        'string' => 'O campo :attribute tem de ter :value caracteres ou menos.',
        'array' => 'O campo :attribute nÃƒÂ£o pode ter mais de :value itens.',
    ],
    'max' => [
        'numeric' => 'O campo :attribute nÃƒÂ£o deverÃƒÂ¡ conter um valor superior a :max.',
        'file' => 'O campo :attribute nÃƒÂ£o deverÃƒÂ¡ ter um tamanho superior a :max kilobytes.',
        'string' => 'O campo :attribute nÃƒÂ£o deverÃƒÂ¡ conter mais de :max caracteres.',
        'array' => 'O campo :attribute nÃƒÂ£o deverÃƒÂ¡ conter mais de :max elementos.',
    ],
    'mimes' => 'O campo :attribute deverÃƒÂ¡ conter um ficheiro do tipo: :values.',
    'mimetypes' => 'O campo :attribute deverÃƒÂ¡ conter um ficheiro do tipo: :values.',
    'min' => [
        'numeric' => 'O campo :attribute deverÃƒÂ¡ ter um valor superior ou igual a :min.',
        'file' => 'O campo :attribute deverÃƒÂ¡ ter no mÃƒÂ­nimo :min kilobytes.',
        'string' => 'O campo :attribute deverÃƒÂ¡ conter no mÃƒÂ­nimo :min caracteres.',
        'array' => 'O campo :attribute deverÃƒÂ¡ conter no mÃƒÂ­nimo :min elementos.',
    ],
    'not_in' => 'O campo :attribute contÃƒÂ©m um valor invÃƒÂ¡lido.',
    'not_regex' => 'O formato de :attribute nÃƒÂ£o ÃƒÂ© vÃƒÂ¡lido',
    'numeric' => 'O campo :attribute deverÃƒÂ¡ conter um valor numÃƒÂ©rico.',
    'password' => 'A password estÃƒÂ¡ errada.',
    'present' => 'O campo :attribute deverÃƒÂ¡ estar presente.',
    'regex' => 'O formato do valor para o campo :attribute ÃƒÂ© invÃƒÂ¡lido.',
    'required' => 'Ãƒâ€° obrigatÃƒÂ³ria a indicaÃƒÂ§ÃƒÂ£o de um valor para o campo :attribute.',
    'required_if' => 'Ãƒâ€° obrigatÃƒÂ³ria a indicaÃƒÂ§ÃƒÂ£o de um valor para o campo :attribute quando o valor do campo :other ÃƒÂ© igual a :value.',
    'required_unless' => 'Ãƒâ€° obrigatÃƒÂ³ria a indicaÃƒÂ§ÃƒÂ£o de um valor para o campo :attribute a menos que :other esteja presente em :values.',
    'required_with' => 'Ãƒâ€° obrigatÃƒÂ³ria a indicaÃƒÂ§ÃƒÂ£o de um valor para o campo :attribute quando :values estÃƒÂ¡ presente.',
    'required_with_all' => 'Ãƒâ€° obrigatÃƒÂ³ria a indicaÃƒÂ§ÃƒÂ£o de um valor para o campo :attribute quando um dos :values estÃƒÂ¡ presente.',
    'required_without' => 'Ãƒâ€° obrigatÃƒÂ³ria a indicaÃƒÂ§ÃƒÂ£o de um valor para o campo :attribute quando :values nÃƒÂ£o estÃƒÂ¡ presente.',
    'required_without_all' => 'Ãƒâ€° obrigatÃƒÂ³ria a indicaÃƒÂ§ÃƒÂ£o de um valor para o campo :attribute quando nenhum dos :values estÃƒÂ¡ presente.',
    'same' => 'Os campos :attribute e :other deverÃƒÂ£o conter valores iguais.',
    'size' => [
        'numeric' => 'O campo :attribute deverÃƒÂ¡ conter o valor :size.',
        'file' => 'O campo :attribute deverÃƒÂ¡ ter o tamanho de :size kilobytes.',
        'string' => 'O campo :attribute deverÃƒÂ¡ conter :size caracteres.',
        'array' => 'O campo :attribute deverÃƒÂ¡ conter :size elementos.',
    ],
    'starts_with' => 'O campo :attribute tem de comeÃƒÂ§ar com um dos valores seguintes: :values',
    'string' => 'O campo :attribute deverÃƒÂ¡ conter texto.',
    'timezone' => 'O campo :attribute deverÃƒÂ¡ ter um fuso horÃƒÂ¡rio vÃƒÂ¡lido.',
    'unique' => 'O valor indicado para o campo :attribute jÃƒÂ¡ se encontra registado.',
    'uploaded' => 'O upload do ficheiro :attribute falhou.',
    'url' => 'O formato do URL indicado para o campo :attribute ÃƒÂ© invÃƒÂ¡lido.',
    'uuid' => ':attribute tem de ser um UUID vÃƒÂ¡lido.',

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Language Lines
    |--------------------------------------------------------------------------
    |
    | Here you may specify custom validation messages for attributes using the
    | convention "attribute.rule" to name the lines. This makes it quick to
    | specify a specific custom language line for a given attribute rule.
    |
    */

    'custom' => [
        'attribute-name' => [
            'rule-name' => 'custom-message',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Attributes
    |--------------------------------------------------------------------------
    |
    | The following language lines are used to swap attribute place-holders
    | with something more reader friendly such as E-Mail Address instead
    | of "email". This simply helps us make messages a little cleaner.
    |
    */

    'attributes' => [
    ],
];



