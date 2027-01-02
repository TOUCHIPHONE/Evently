<section class="campus-tools">
    <h2>{{ __('مساحتي التعليمية') }}</h2>
    <div>
        @foreach([
            ['learning.participant','book','مكتبتي التعليمية','محاضرات وملاحظات الدورات'],
            ['quizzes.index','list','اختباراتي','الأسئلة والنتائج'],
            ['ai.index','spark','المساعد الذكي','الأسئلة وتلخيص النصوص'],
            ['account.certificates','award','شهاداتي','شهادات المشاركة والإنجاز']
        ] as [$destination,$symbol,$name,$hint])
            <a href="{{ route($destination) }}">
                <svg class="i" aria-hidden="true"><use href="{{ asset('icons.svg') }}?v=2#{{ $symbol }}"/></svg>
                <strong>{{ __($name) }}</strong><span>{{ __($hint) }}</span>
            </a>
        @endforeach
    </div>
</section>
