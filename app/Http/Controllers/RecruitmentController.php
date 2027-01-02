<?php

namespace App\Http\Controllers;

use App\Models\RecruitmentApplication;
use App\Models\RecruitmentQuestion;
use App\Models\Setting;
use App\Traits\LogsActivity;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

class RecruitmentController extends Controller
{
    use LogsActivity;

    public static function isOpen(): bool
    {
        return (bool) (self::heroState()['open'] ?? false);
    }

    /**
     * Status efektif + label tombol + hitung mundur untuk hero.
     * Jadwal: buka bila saklar ON dan kini di dalam [mulai, berakhir].
     */
    public static function heroState(): array
    {
        try {
            $vals = Setting::whereIn('key', ['recruitment_open', 'recruitment_starts_at', 'recruitment_ends_at'])
                ->pluck('value', 'key');
            $manual = ($vals['recruitment_open'] ?? '0') === '1';
            $now = now();
            $start = self::parseSchedule($vals['recruitment_starts_at'] ?? null);
            $end = self::parseSchedule($vals['recruitment_ends_at'] ?? null);
            $open = $manual && (! $start || $now->greaterThanOrEqualTo($start)) && (! $end || $now->lessThanOrEqualTo($end));
            $countdown = '';
            if ($open && $end) {
                $countdown = 'Ditutup '.$end->locale('id')->translatedFormat('j M');
            } elseif (! $open && $start && $now->lessThan($start)) {
                $countdown = 'Dibuka '.$start->locale('id')->translatedFormat('j M');
            }

            return ['open' => $open, 'label' => $open ? 'Gabung Sekarang' : 'Pendaftaran Ditutup', 'countdown' => $countdown];
        } catch (\Throwable $e) {
            return ['open' => false, 'label' => 'Gabung Menjadi Administrator', 'countdown' => ''];
        }
    }

    protected static function parseSchedule(mixed $v): ?Carbon
    {
        $v = trim((string) ($v ?? ''));
        if ($v === '') {
            return null;
        }
        try {
            return Carbon::parse($v);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** @return Collection<int, RecruitmentQuestion> */
    public static function activeQuestions()
    {
        return RecruitmentQuestion::where('is_active', true)->orderBy('order')->orderBy('id')->get();
    }

    // POST /pendaftaran — kirim formulir (throttle + honeypot di route).
    public function store(Request $request)
    {
        if ($request->filled('website')) {
            return response()->json(['ok' => true, 'message' => 'Terima kasih! Pendaftaranmu sudah kami terima.']);
        }
        if (! self::isOpen()) {
            return response()->json(['ok' => false, 'message' => 'Pendaftaran sedang ditutup.'], 403);
        }

        $questions = self::activeQuestions();
        $rules = ['website' => 'nullable|string|max:0'];
        foreach ($questions as $q) {
            $key = 'q_'.$q->id;
            $rule = [$q->required ? 'required' : 'nullable'];
            if ($q->type === 'select') {
                $rule[] = Rule::in($q->options ?? []);
            } else {
                $rule[] = 'string';
            }
            $rule[] = 'max:'.min(5000, $q->max_length ?: 1000);
            $rules[$key] = $rule;
        }
        $data = $request->validate($rules);

        $answers = [];
        foreach ($questions as $q) {
            $key = 'q_'.$q->id;
            if (! array_key_exists($key, $data) || $data[$key] === null || $data[$key] === '') {
                continue;
            }
            // SALINAN label/tipe/jawaban saat dikirim: ubah/hapus pertanyaan tak merusak data lama.
            $answers[] = [
                'question_id' => $q->id,
                'label' => $q->label,
                'type' => $q->type,
                'answer' => (string) $data[$key],
            ];
        }

        $app = RecruitmentApplication::create(['answers' => $answers]);

        return response()->json(['ok' => true, 'message' => 'Terima kasih! Pendaftaranmu sudah kami terima.']);
    }

    // ----- Dashboard: status -----
    public function status()
    {
        return response()->json(['ok' => true, 'data' => [
            'open' => self::isOpen(),
            'manual' => Setting::where('key', 'recruitment_open')->value('value') === '1',
            'starts_at' => Setting::where('key', 'recruitment_starts_at')->value('value'),
            'ends_at' => Setting::where('key', 'recruitment_ends_at')->value('value'),
        ]]);
    }

    public function updateStatus(Request $request)
    {
        $data = $request->validate([
            'open' => 'required|boolean',
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date|after_or_equal:starts_at',
        ]);
        Setting::updateOrCreate(['key' => 'recruitment_open'], ['value' => $data['open'] ? '1' : '0']);
        Setting::updateOrCreate(['key' => 'recruitment_starts_at'], ['value' => $data['starts_at'] ?? null]);
        Setting::updateOrCreate(['key' => 'recruitment_ends_at'], ['value' => $data['ends_at'] ?? null]);
        $this->logActivity('recruitment.status');

        return response()->json(['ok' => true, 'data' => ['open' => self::isOpen()]]);
    }

    // ----- Dashboard: pertanyaan -----
    public function questions()
    {
        return response()->json(['ok' => true, 'data' => RecruitmentQuestion::orderBy('order')->orderBy('id')->get()]);
    }

    protected function questionRules(bool $selectQuestion): array
    {
        $rules = [
            'label' => 'required|string|max:200',
            'type' => ['required', Rule::in(RecruitmentQuestion::TYPES)],
            'required' => 'nullable|boolean',
            'help_text' => 'nullable|string|max:200',
            'max_length' => 'nullable|integer|min:1|max:5000',
            'order' => 'nullable|integer|min:0|max:10000',
            'is_active' => 'nullable|boolean',
        ];

        if ($selectQuestion) {
            $rules['options'] = 'nullable|array|max:10';
            $rules['options.*'] = 'required|string|max:100';
        }

        return $rules;
    }

    protected function normalizeQuestion(array $data): array
    {
        if (($data['type'] ?? null) !== 'select') {
            $data['options'] = null;
        } else {
            $opts = collect($data['options'] ?? [])->map(fn ($o) => trim((string) $o))->filter()->values()->all();
            if (count($opts) < 2 || count($opts) > 10) {
                abort(response()->json(['ok' => false, 'message' => 'Opsi select 2-10 baris terisi.'], 422));
            }
            $data['options'] = $opts;
        }
        foreach (['required', 'is_active'] as $b) {
            if (array_key_exists($b, $data)) {
                $data[$b] = (bool) $data[$b];
            }
        }

        return $data;
    }

    public function storeQuestion(Request $request)
    {
        $data = $this->normalizeQuestion($request->validate($this->questionRules($request->input('type') === 'select')));
        $data['order'] = $data['order'] ?? (int) (RecruitmentQuestion::max('order') + 1);
        $data['is_active'] = (bool) ($data['is_active'] ?? true);
        $q = RecruitmentQuestion::create($data);
        $this->logActivity('recruitment.question', $q);

        return response()->json(['ok' => true, 'data' => $q], 201);
    }

    public function updateQuestion(Request $request, RecruitmentQuestion $question)
    {
        $data = $this->normalizeQuestion($request->validate($this->questionRules($request->input('type') === 'select')));
        $question->update($data);
        $this->logActivity('recruitment.question', $question);

        return response()->json(['ok' => true, 'data' => $question->fresh()]);
    }

    public function destroyQuestion(RecruitmentQuestion $question)
    {
        $question->delete();
        $this->logActivity('recruitment.question', $question);

        return response()->json(['ok' => true]);
    }

    public function moveQuestion(Request $request, RecruitmentQuestion $question)
    {
        $data = $request->validate(['direction' => 'required|in:up,down']);
        $neighbor = RecruitmentQuestion::query()
            ->when($data['direction'] === 'up',
                fn ($q) => $q->where('order', '<=', $question->order)->where('id', '!=', $question->id)->orderByDesc('order')->orderByDesc('id'),
                fn ($q) => $q->where('order', '>=', $question->order)->where('id', '!=', $question->id)->orderBy('order')->orderBy('id'))
            ->first();

        if (! $neighbor) {
            return response()->json(['ok' => false, 'message' => 'Sudah di ujung.'], 422);
        }

        [$question->order, $neighbor->order] = [$neighbor->order, $question->order];
        $question->save();
        $neighbor->save();
        $this->logActivity('recruitment.question', $question);

        return response()->json(['ok' => true]);
    }

    // ----- Dashboard: pendaftar -----
    public function applications(Request $request)
    {
        if (! $request->expectsJson()) {
            return redirect()->route('dashboard.settings.page');
        }
        $items = RecruitmentApplication::orderByDesc('id')->paginate(15)->withQueryString();

        return response()->json(['ok' => true, 'data' => $items]);
    }

    public function unreadCount()
    {
        return response()->json(['ok' => true, 'data' => ['total' => RecruitmentApplication::whereNull('read_at')->count()]]);
    }

    public function showApplication(RecruitmentApplication $application)
    {
        if (empty($application->read_at)) {
            $application->forceFill(['read_at' => now()])->save();
        }

        return response()->json(['ok' => true, 'data' => $application->fresh()]);
    }

    public function destroyApplication(RecruitmentApplication $application)
    {
        $application->delete();
        $this->logActivity('recruitment.delete', $application);

        return response()->json(['ok' => true]);
    }
}
