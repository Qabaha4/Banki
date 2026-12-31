<?php

/*
 * Rules used by the sign-in, registration and password pages. Anything not
 * listed here falls back to the English message.
 */
return [
    'confirmed' => 'تأكيد :attribute غير مطابق.',
    'email' => 'يجب أن يكون :attribute بريداً إلكترونياً صالحاً.',
    'lowercase' => 'يجب كتابة :attribute بأحرف صغيرة.',
    'max' => [
        'string' => 'يجب ألا يتجاوز :attribute :max حرفاً.',
    ],
    'min' => [
        'string' => 'يجب ألا يقل :attribute عن :min أحرف.',
    ],
    'required' => 'حقل :attribute مطلوب.',
    'string' => 'يجب أن يكون :attribute نصاً.',
    'unique' => ':attribute مستخدم من قبل.',

    'attributes' => [
        'code' => 'الرمز',
        'email' => 'البريد الإلكتروني',
        'name' => 'الاسم',
        'password' => 'كلمة المرور',
        'recovery_code' => 'رمز الاسترداد',
    ],
];
