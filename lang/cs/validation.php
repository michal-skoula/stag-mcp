<?php

/* Only the rules the web forms use; anything else falls back to English. */
return [
    'array' => 'Pole :attribute musí být seznam.',
    'between' => [
        'numeric' => 'Pole :attribute musí být mezi :min a :max.',
    ],
    'boolean' => 'Pole :attribute musí být ano nebo ne.',
    'confirmed' => 'Hesla se neshodují.',
    'current_password' => 'Heslo není správné.',
    'email' => 'Pole :attribute musí být platná e-mailová adresa.',
    'in' => 'Vybraná hodnota pole :attribute není platná.',
    'integer' => 'Pole :attribute musí být celé číslo.',
    'lowercase' => 'Pole :attribute musí být malými písmeny.',
    'max' => [
        'string' => 'Pole :attribute může mít nejvýš :max znaků.',
    ],
    'min' => [
        'string' => 'Pole :attribute musí mít alespoň :min znaků.',
    ],
    'required' => 'Vyplň pole :attribute.',
    'string' => 'Pole :attribute musí být text.',
    'unique' => 'Tenhle :attribute už má účet.',

    'attributes' => [
        'name' => 'jméno',
        'email' => 'e-mail',
        'password' => 'heslo',
        'city' => 'město',
        'study_start' => 'rok nástupu',
        'programme' => 'studijní program',
        'faculty' => 'fakulta',
        'language' => 'jazyk',
        'role' => 'role',
    ],
];
