<?php

namespace App\Livewire;

use App\Domain\Master\Models\Project;
use App\Models\ProjectSetupDraft;
use App\Services\ActivityLogService;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class ProjectSetupWizard extends Component
{
    public int $currentStep = 1;

    public array $stepStatus = [1 => 'active', 2 => 'pending', 3 => 'pending'];

    public string $saveStatus = 'idle';

    // Form data
    public string $name = '';

    public string $code = '';

    public string $location = '';

    public string $city = '';

    public string $province = '';

    public string $owner_name = '';

    public string $start_date = '';

    public string $end_date = '';

    public string $contract_value = '';

    public string $description = '';

    public bool $isComplete = false;

    public ?Project $createdProject = null;

    protected function rules()
    {
        return match ($this->currentStep) {
            1 => [
                'name' => ['required', 'string', 'max:255'],
                'code' => ['required', 'string', 'max:50', 'unique:projects,code'],
                'location' => ['nullable', 'string', 'max:255'],
                'city' => ['nullable', 'string', 'max:100'],
                'province' => ['nullable', 'string', 'max:100'],
                'owner_name' => ['nullable', 'string', 'max:255'],
            ],
            2 => [
                'start_date' => ['required', 'date'],
                'end_date' => ['required', 'date', 'after:start_date'],
                'contract_value' => ['nullable', 'numeric', 'min:0'],
            ],
            3 => [
                'description' => ['nullable', 'string'],
            ],
            default => [],
        };
    }

    protected $messages = [
        'name.required' => 'Nama proyek wajib diisi.',
        'code.required' => 'Kode proyek wajib diisi.',
        'code.unique' => 'Kode proyek ini sudah digunakan proyek lain.',
        'start_date.required' => 'Tanggal mulai proyek wajib diisi.',
        'end_date.required' => 'Tanggal selesai wajib diisi.',
        'end_date.after' => 'Tanggal selesai harus setelah tanggal mulai.',
        'contract_value.numeric' => 'Nilai kontrak harus berupa angka.',
        'contract_value.min' => 'Nilai kontrak tidak boleh negatif.',
    ];

    public function mount()
    {
        $draft = ProjectSetupDraft::forUser(auth()->id())->first();

        if ($draft) {
            $this->fill($draft->data ?? []);
            $this->currentStep = $draft->current_step;
            $this->updateStepStatus();
        }
    }

    public function updated($property)
    {
        $this->validateOnly($property);
        $this->autoSaveDraft();
    }

    public function nextStep()
    {
        $this->validate();

        $this->stepStatus[$this->currentStep] = 'completed';
        $this->currentStep++;
        $this->stepStatus[$this->currentStep] = 'active';

        $this->saveDraft();
    }

    public function previousStep()
    {
        if ($this->currentStep > 1) {
            $this->currentStep--;
            $this->updateStepStatus();
            $this->saveDraft();
        }
    }

    public function goToStep(int $step)
    {
        if ($step <= $this->getMaxReachableStep()) {
            $this->currentStep = $step;
            $this->updateStepStatus();
        }
    }

    public function getMaxReachableStep(): int
    {
        $max = 1;
        foreach ($this->stepStatus as $step => $status) {
            if ($status === 'completed') {
                $max = $step + 1;
            }
        }

        return min($max, 3);
    }

    private function updateStepStatus()
    {
        foreach ($this->stepStatus as $step => &$status) {
            if ($step < $this->currentStep) {
                $status = 'completed';
            } elseif ($step === $this->currentStep) {
                $status = 'active';
            } else {
                $status = 'pending';
            }
        }
    }

    public function autoSaveDraft()
    {
        $this->saveStatus = 'saving';

        $this->saveDraft();

        $this->saveStatus = 'saved';
        $this->dispatch('draft-saved');
    }

    public function saveDraft()
    {
        ProjectSetupDraft::updateOrCreate(
            ['user_id' => auth()->id()],
            [
                'current_step' => $this->currentStep,
                'data' => $this->getFormData(),
                'last_saved_at' => now(),
            ]
        );
    }

    private function getFormData(): array
    {
        return [
            'name' => $this->name,
            'code' => $this->code,
            'location' => $this->location,
            'city' => $this->city,
            'province' => $this->province,
            'owner_name' => $this->owner_name,
            'start_date' => $this->start_date,
            'end_date' => $this->end_date,
            'contract_value' => $this->contract_value,
            'description' => $this->description,
        ];
    }

    public function submit()
    {
        $this->validate();

        return DB::transaction(function () {
            $project = Project::create([
                ...$this->getFormData(),
                'created_by' => auth()->id(),
                'status' => 'planning',
            ]);

            ProjectSetupDraft::forUser(auth()->id())->delete();

            app(ActivityLogService::class)->logCreate(
                module: 'project',
                referenceId: (string) $project->getKey(),
                description: "Proyek \"{$project->name}\" berhasil dibuat melalui setup wizard."
            );

            $this->isComplete = true;
            $this->createdProject = $project;

            return redirect()->route('admin.projects.show', $project)
                ->with('success', 'Proyek berhasil dibuat. Anda dapat mulai mengelola data proyek sekarang.');
        });
    }

    public function discardDraft()
    {
        ProjectSetupDraft::forUser(auth()->id())->delete();

        $this->reset();
        $this->currentStep = 1;
        $this->stepStatus = [1 => 'active', 2 => 'pending', 3 => 'pending'];
    }

    public function render()
    {
        return view('livewire.project-setup-wizard', [
            'lastSavedAt' => ProjectSetupDraft::forUser(auth()->id())->value('last_saved_at'),
        ]);
    }
}
