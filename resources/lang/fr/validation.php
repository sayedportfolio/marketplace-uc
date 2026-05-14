<?php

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

    'accepted'        => 'Le champ :attribute doit ÃƒÂªtre acceptÃƒÂ©.',
    'active_url'      => "Le champ :attribute n'est pas une URL valide.",
    'after'           => 'Le champ :attribute doit ÃƒÂªtre une date postÃƒÂ©rieure au :date.',
    'after_or_equal'  => 'Le champ :attribute doit ÃƒÂªtre une date postÃƒÂ©rieure ou ÃƒÂ©gale au :date.',
    'alpha'           => 'Le champ :attribute doit contenir uniquement des lettres.',
    'alpha_dash'      => 'Le champ :attribute doit contenir uniquement des lettres, des chiffres et des tirets.',
    'alpha_num'       => 'Le champ :attribute doit contenir uniquement des chiffres et des lettres.',
    'array'           => 'Le champ :attribute doit ÃƒÂªtre un tableau.',
    'before'          => 'Le champ :attribute doit ÃƒÂªtre une date antÃƒÂ©rieure au :date.',
    'before_or_equal' => 'Le champ :attribute doit ÃƒÂªtre une date antÃƒÂ©rieure ou ÃƒÂ©gale au :date.',
    'between'         => [
        'numeric' => 'La valeur de :attribute doit ÃƒÂªtre comprise entre :min et :max.',
        'file'    => 'La taille du fichier de :attribute doit ÃƒÂªtre comprise entre :min et :max kilo-octets.',
        'string'  => 'Le texte :attribute doit contenir entre :min et :max caractÃƒÂ¨res.',
        'array'   => 'Le tableau :attribute doit contenir entre :min et :max ÃƒÂ©lÃƒÂ©ments.',
    ],
    'boolean'        => 'Le champ :attribute doit ÃƒÂªtre vrai ou faux.',
    'confirmed'      => 'Le champ de confirmation :attribute ne correspond pas.',
    'date'           => "Le champ :attribute n'est pas une date valide.",
    'date_equals'    => 'Le champ :attribute doit ÃƒÂªtre une date ÃƒÂ©gale ÃƒÂ  :date.',
    'date_format'    => 'Le champ :attribute ne correspond pas au format :format.',
    'different'      => 'Les champs :attribute et :other doivent ÃƒÂªtre diffÃƒÂ©rents.',
    'digits'         => 'Le champ :attribute doit contenir :digits chiffres.',
    'digits_between' => 'Le champ :attribute doit contenir entre :min et :max chiffres.',
    'dimensions'     => "La taille de l'image :attribute n'est pas conforme.",
    'distinct'       => 'Le champ :attribute a une valeur en double.',
    'email'          => 'Le champ :attribute doit ÃƒÂªtre une adresse email valide.',
    'ends_with'      => 'Le champ :attribute doit se terminer par une des valeurs suivantes : :values',
    'exists'         => 'Le champ :attribute sÃƒÂ©lectionnÃƒÂ© est invalide.',
    'file'           => 'Le champ :attribute doit ÃƒÂªtre un fichier.',
    'filled'         => 'Le champ :attribute doit avoir une valeur.',
    'gt'             => [
        'numeric' => 'La valeur de :attribute doit ÃƒÂªtre supÃƒÂ©rieure ÃƒÂ  :value.',
        'file'    => 'La taille du fichier de :attribute doit ÃƒÂªtre supÃƒÂ©rieure ÃƒÂ  :value kilo-octets.',
        'string'  => 'Le texte :attribute doit contenir plus de :value caractÃƒÂ¨res.',
        'array'   => 'Le tableau :attribute doit contenir plus de :value ÃƒÂ©lÃƒÂ©ments.',
    ],
    'gte' => [
        'numeric' => 'La valeur de :attribute doit ÃƒÂªtre supÃƒÂ©rieure ou ÃƒÂ©gale ÃƒÂ  :value.',
        'file'    => 'La taille du fichier de :attribute doit ÃƒÂªtre supÃƒÂ©rieure ou ÃƒÂ©gale ÃƒÂ  :value kilo-octets.',
        'string'  => 'Le texte :attribute doit contenir au moins :value caractÃƒÂ¨res.',
        'array'   => 'Le tableau :attribute doit contenir au moins :value ÃƒÂ©lÃƒÂ©ments.',
    ],
    'image'    => 'Le champ :attribute doit ÃƒÂªtre une image.',
    'in'       => 'Le champ :attribute est invalide.',
    'in_array' => "Le champ :attribute n'existe pas dans :other.",
    'integer'  => 'Le champ :attribute doit ÃƒÂªtre un entier.',
    'ip'       => 'Le champ :attribute doit ÃƒÂªtre une adresse IP valide.',
    'ipv4'     => 'Le champ :attribute doit ÃƒÂªtre une adresse IPv4 valide.',
    'ipv6'     => 'Le champ :attribute doit ÃƒÂªtre une adresse IPv6 valide.',
    'json'     => 'Le champ :attribute doit ÃƒÂªtre un document JSON valide.',
    'lt'       => [
        'numeric' => 'La valeur de :attribute doit ÃƒÂªtre infÃƒÂ©rieure ÃƒÂ  :value.',
        'file'    => 'La taille du fichier de :attribute doit ÃƒÂªtre infÃƒÂ©rieure ÃƒÂ  :value kilo-octets.',
        'string'  => 'Le texte :attribute doit contenir moins de :value caractÃƒÂ¨res.',
        'array'   => 'Le tableau :attribute doit contenir moins de :value ÃƒÂ©lÃƒÂ©ments.',
    ],
    'lte' => [
        'numeric' => 'La valeur de :attribute doit ÃƒÂªtre infÃƒÂ©rieure ou ÃƒÂ©gale ÃƒÂ  :value.',
        'file'    => 'La taille du fichier de :attribute doit ÃƒÂªtre infÃƒÂ©rieure ou ÃƒÂ©gale ÃƒÂ  :value kilo-octets.',
        'string'  => 'Le texte :attribute doit contenir au plus :value caractÃƒÂ¨res.',
        'array'   => 'Le tableau :attribute doit contenir au plus :value ÃƒÂ©lÃƒÂ©ments.',
    ],
    'max' => [
        'numeric' => 'La valeur de :attribute ne peut ÃƒÂªtre supÃƒÂ©rieure ÃƒÂ  :max.',
        'file'    => 'La taille du fichier de :attribute ne peut pas dÃƒÂ©passer :max kilo-octets.',
        'string'  => 'Le texte de :attribute ne peut contenir plus de :max caractÃƒÂ¨res.',
        'array'   => 'Le tableau :attribute ne peut contenir plus de :max ÃƒÂ©lÃƒÂ©ments.',
    ],
    'mimes'     => 'Le champ :attribute doit ÃƒÂªtre un fichier de type : :values.',
    'mimetypes' => 'Le champ :attribute doit ÃƒÂªtre un fichier de type : :values.',
    'min'       => [
        'numeric' => 'La valeur de :attribute doit ÃƒÂªtre supÃƒÂ©rieure ou ÃƒÂ©gale ÃƒÂ  :min.',
        'file'    => 'La taille du fichier de :attribute doit ÃƒÂªtre supÃƒÂ©rieure ÃƒÂ  :min kilo-octets.',
        'string'  => 'Le texte :attribute doit contenir au moins :min caractÃƒÂ¨res.',
        'array'   => 'Le tableau :attribute doit contenir au moins :min ÃƒÂ©lÃƒÂ©ments.',
    ],
    'not_in'               => "Le champ :attribute sÃƒÂ©lectionnÃƒÂ© n'est pas valide.",
    'not_regex'            => "Le format du champ :attribute n'est pas valide.",
    'numeric'              => 'Le champ :attribute doit contenir un nombre.',
    'password'             => 'Le mot de passe est incorrect',
    'present'              => 'Le champ :attribute doit ÃƒÂªtre prÃƒÂ©sent.',
    'regex'                => 'Le format du champ :attribute est invalide.',
    'required'             => 'Le champ :attribute est obligatoire.',
    'required_if'          => 'Le champ :attribute est obligatoire quand la valeur de :other est :value.',
    'required_unless'      => 'Le champ :attribute est obligatoire sauf si :other est :values.',
    'required_with'        => 'Le champ :attribute est obligatoire quand :values est prÃƒÂ©sent.',
    'required_with_all'    => 'Le champ :attribute est obligatoire quand :values sont prÃƒÂ©sents.',
    'required_without'     => "Le champ :attribute est obligatoire quand :values n'est pas prÃƒÂ©sent.",
    'required_without_all' => "Le champ :attribute est requis quand aucun de :values n'est prÃƒÂ©sent.",
    'same'                 => 'Les champs :attribute et :other doivent ÃƒÂªtre identiques.',
    'size'                 => [
        'numeric' => 'La valeur de :attribute doit ÃƒÂªtre :size.',
        'file'    => 'La taille du fichier de :attribute doit ÃƒÂªtre de :size kilo-octets.',
        'string'  => 'Le texte de :attribute doit contenir :size caractÃƒÂ¨res.',
        'array'   => 'Le tableau :attribute doit contenir :size ÃƒÂ©lÃƒÂ©ments.',
    ],
    'starts_with' => 'Le champ :attribute doit commencer avec une des valeurs suivantes : :values',
    'string'      => 'Le champ :attribute doit ÃƒÂªtre une chaÃƒÂ®ne de caractÃƒÂ¨res.',
    'timezone'    => 'Le champ :attribute doit ÃƒÂªtre un fuseau horaire valide.',
    'unique'      => 'La valeur du champ :attribute est dÃƒÂ©jÃƒÂ  utilisÃƒÂ©e.',
    'uploaded'    => "Le fichier du champ :attribute n'a pu ÃƒÂªtre tÃƒÂ©lÃƒÂ©versÃƒÂ©.",
    'url'         => "Le format de l'URL de :attribute n'est pas valide.",
    'uuid'        => 'Le champ :attribute doit ÃƒÂªtre un UUID valide',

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
        'name'                  => 'nom',
        'username'              => "nom d'utilisateur",
        'email'                 => 'adresse email',
        'first_name'            => 'prÃƒÂ©nom',
        'last_name'             => 'nom',
        'password'              => 'mot de passe',
        'password_confirmation' => 'confirmation du mot de passe',
        'city'                  => 'ville',
        'country'               => 'pays',
        'address'               => 'adresse',
        'phone'                 => 'tÃƒÂ©lÃƒÂ©phone',
        'mobile'                => 'portable',
        'age'                   => 'ÃƒÂ¢ge',
        'sex'                   => 'sexe',
        'gender'                => 'genre',
        'day'                   => 'jour',
        'month'                 => 'mois',
        'year'                  => 'annÃƒÂ©e',
        'hour'                  => 'heure',
        'minute'                => 'minute',
        'second'                => 'seconde',
        'title'                 => 'titre',
        'content'               => 'contenu',
        'description'           => 'description',
        'excerpt'               => 'extrait',
        'date'                  => 'date',
        'time'                  => 'heure',
        'available'             => 'disponible',
        'size'                  => 'taille',
    ],
];


