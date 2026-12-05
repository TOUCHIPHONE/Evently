
<section class="panel form-section" style="margin-bottom:24px" id="manual-checkin">
 <div class="panel-heading"><div><h2>تسجيل الحضور يدوياً</h2><p>اختر الفعالية والجلسة ثم اضغط موافقة بجانب اسم المشارك.</p></div><span class="pill pill-green">بدون باركود</span></div>
 <form action="{{ route('checkin.form') }}#manual-checkin" method="get" class="form-grid">
  <label>الفعالية<select name="event_id" required><option value="">اختر الفعالية</option>@foreach($events as $event)<option value="{{ $event->id }}" @selected($selectedEvent?->id===$event->id)>{{ $event->title }} — {{ $event->starts_at->format('d/m/Y') }}</option>@endforeach</select></label>
  <div style="align-self:end"><button class="btn btn-primary btn-block">عرض المشاركين</button></div>
 </form>
 @if($selectedEvent)
 <div class="divider-line"></div>
 <form action="{{ route('checkin.form') }}#manual-checkin" method="get" class="form-grid">
  <input type="hidden" name="event_id" value="{{ $selectedEvent->id }}">
  <label>الجلسة<select name="session_id" required>@foreach($manualSessions as $session)<option value="{{ $session->id }}" @selected($selectedSession?->id===$session->id)>{{ $session->title }} — {{ $session->starts_at->format('d/m/Y H:i') }}</option>@endforeach</select></label>
  <label>البحث عن مشارك<input name="search" value="{{ $search }}" maxlength="120" placeholder="الاسم أو البريد الإلكتروني"></label>
  <div class="full"><button class="btn btn-outline">بحث / عرض الجلسة</button></div>
 </form>
 @if($selectedSession && $participants)
 @php $open=now()->betweenIncluded($selectedSession->starts_at->copy()->subHour(),$selectedSession->ends_at->copy()->addHours(3)); @endphp
 <p class="note-small">{{ $participants->total() }} مشارك مؤكد — {{ $open?'التسجيل متاح الآن':'التسجيل مغلق حالياً لهذه الجلسة' }}</p>
 <div class="table-scroll"><table class="data-table"><thead><tr><th>المشارك</th><th>البريد الإلكتروني</th><th>الحالة</th><th>تأكيد الحضور</th></tr></thead><tbody>
 @forelse($participants as $participant)
 <tr><td>{{ $participant->user->name }}</td><td>{{ $participant->user->email }}</td>
 <td>@if($participant->attendance->isNotEmpty())<span class="pill pill-green">تم الحضور</span>@else<span class="pill pill-gray">لم يسجل الحضور</span>@endif</td>
 <td>@if($participant->attendance->isNotEmpty())<span class="muted">{{ $participant->attendance->first()->checked_in_at->format('d/m/Y H:i') }}</span>
 @elseif($open)<form method="post" action="{{ route('checkin.manual',$participant) }}">@csrf<input type="hidden" name="event_session_id" value="{{ $selectedSession->id }}"><input type="hidden" name="search" value="{{ $search }}"><input type="hidden" name="page" value="{{ $participants->currentPage() }}"><button class="btn btn-primary btn-sm" type="submit"><svg class="i"><use href="{{ asset('icons.svg') }}#check"></use></svg> موافقة على الحضور</button></form>
 @else<span class="muted">خارج وقت الحضور</span>@endif</td></tr>
 @empty<tr><td colspan="4">لا يوجد مشاركون مطابقون.</td></tr>@endforelse
 </tbody></table></div>{{ $participants->links('partials.pagination') }}
 @endif
 @endif
</section>
