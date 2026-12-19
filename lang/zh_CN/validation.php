<?php

// Chinese messages for the validation rules this app uses. Any rule not listed here falls back to English.
return [
    'confirmed' => ':attribute 两次输入不一致。',
    'different' => ':attribute 必须与 :other 不同。',
    'digits'    => ':attribute 必须是 :digits 位数字。',
    'email'     => ':attribute 必须是有效的电邮地址。',
    'file'      => ':attribute 必须是文件。',
    'max'       => [
        'file'   => ':attribute 不能大于 :max KB。',
        'string' => ':attribute 不能超过 :max 个字符。',
    ],
    'mimes'     => ':attribute 必须是以下格式的文件：:values。',
    'min'       => [
        'string' => ':attribute 至少需要 :min 个字符。',
    ],
    'regex'     => ':attribute 格式不正确。',
    'required'  => '请填写:attribute。',
    'string'    => ':attribute 必须是文字。',
    'unique'    => ':attribute 已被使用。',
    'uploaded'  => ':attribute 上传失败。',

    'attributes' => [
        'code'               => '验证码',
        'current_password'   => '当前密码',
        'email'              => '电邮',
        'email_confirmation' => '确认电邮',
        'name'               => '姓名',
        'password'           => '密码',
        'phone'              => '电话',
        'reason'             => '原因',
        'receipt'            => '收据',
    ],
];
