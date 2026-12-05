@php
    $student = $certificate->student;
    $course  = $certificate->course;
    $issued  = $certificate->issued_at;
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>شهادة {{ $certificate->reference }}</title>
    <style>
        @page { margin: 0; }
        body {
            font-family: xbriyaz, dejavusans, sans-serif;
            color: #1f2d3d;
            margin: 0;
            padding: 0;
        }
        .frame {
            margin: 10mm;
            padding: 12mm 16mm;
            border: 3px solid #1b3a6b;
            height: 170mm;
        }
        .inner {
            border: 1px solid #c9a227;
            padding: 10mm;
            height: 146mm;
            text-align: center;
        }
        .brand {
            font-size: 15pt;
            letter-spacing: 1px;
            color: #1b3a6b;
            font-weight: bold;
        }
        .brand small {
            display: block;
            font-size: 9pt;
            color: #6b7a90;
            letter-spacing: 0;
            font-weight: normal;
            margin-top: 2mm;
        }
        .title {
            font-size: 34pt;
            font-weight: bold;
            color: #1b3a6b;
            margin: 10mm 0 3mm 0;
        }
        .rule {
            width: 40mm;
            border-top: 2px solid #c9a227;
            margin: 0 auto 8mm auto;
        }
        .lead {
            font-size: 12pt;
            color: #55627a;
            margin-bottom: 4mm;
        }
        .name {
            font-size: 26pt;
            font-weight: bold;
            color: #0f172a;
            margin: 2mm 0 6mm 0;
        }
        .course {
            font-size: 16pt;
            font-weight: bold;
            color: #1b3a6b;
            margin-bottom: 8mm;
        }
        .meta {
            font-size: 10pt;
            color: #55627a;
            margin-top: 10mm;
        }
        .meta span { margin: 0 4mm; }
        .ref {
            font-size: 9pt;
            color: #6b7a90;
            margin-top: 8mm;
            border-top: 1px solid #e3e8ef;
            padding-top: 4mm;
        }
        .score {
            font-size: 11pt;
            color: #0f7b52;
            font-weight: bold;
        }
    </style>
</head>
<body>
<div class="frame">
    <div class="inner">

        <div class="brand">
            E-Learning
            <small>منصة كورسات عربية</small>
        </div>

        <div class="title">شهادة إتمام</div>
        <div class="rule"></div>

        <div class="lead">تشهد المنصة بأن</div>
        <div class="name">{{ $student?->name }}</div>

        <div class="lead">قد أتم بنجاح كورس</div>
        <div class="course">{{ $course?->title }}</div>

        <div class="score">الدرجة النهائية: {{ $certificate->final_score }}%</div>

        <div class="meta">
            <span>تاريخ الإصدار: {{ $issued?->format('Y-m-d') }}</span>
            <span>المدرب: {{ $course?->instructor?->name }}</span>
        </div>

        <div class="ref">
            رقم الشهادة: {{ $certificate->reference }}
            &nbsp;|&nbsp;
            للتحقق: {{ $verifyUrl }}
        </div>

    </div>
</div>
</body>
</html>
