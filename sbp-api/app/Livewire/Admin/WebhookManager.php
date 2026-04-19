<?php

namespace App\Livewire\Admin;

use App\Domain\Master\Models\Webhook;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Livewire component for admin webhook management
 */
class WebhookManager extends Component
{
    use WithPagination;

    protected $paginationTheme = 'tailwind';

    public string $search = '';

    public ?bool $filterActive = null;

    public bool $showModal = false;

    public bool $showDeleteModal = false;

    public ?Webhook $editingWebhook = null;

    public ?Webhook $deletingWebhook = null;

    // Form fields
    public string $url = '';

    public string $secret = '';

    public string $name = '';

    public string $description = '';

    public array $selectedEvents = [];

    public bool $isActive = true;

    protected function rules(): array
    {
        return [
            'url' => 'required|url|max:500',
            'secret' => 'required|string|min:16|max:255',
            'name' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:1000',
            'selectedEvents' => 'required|array|min:1',
            'selectedEvents.*' => 'string|in:'.implode(',', Webhook::getAllowedEventTypes()),
        ];
    }

    public function render()
    {
        $query = Webhook::query()
            ->when($this->search, fn ($q) => $q->where('name', 'like', "%{$this->search}%")
                ->orWhere('url', 'like', "%{$this->search}%"))
            ->when($this->filterActive !== null, fn ($q) => $q->where('is_active', $this->filterActive))
            ->orderBy('created_at', 'desc');

        $webhooks = $query->paginate(15);

        $availableEvents = Webhook::getAllowedEventTypes();

        return view('livewire.admin.webhook-manager', [
            'webhooks' => $webhooks,
            'availableEvents' => $availableEvents,
        ]);
    }

    public function openCreateModal(): void
    {
        $this->resetForm();
        $this->showModal = true;
    }

    public function openEditModal(Webhook $webhook): void
    {
        $this->editingWebhook = $webhook;
        $this->url = $webhook->url;
        $this->secret = $webhook->secret;
        $this->name = $webhook->name ?? '';
        $this->description = $webhook->description ?? '';
        $this->selectedEvents = $webhook->events ?? [];
        $this->isActive = $webhook->is_active;
        $this->showModal = true;
    }

    public function saveWebhook(): void
    {
        $this->validate();

        $data = [
            'url' => $this->url,
            'secret' => $this->secret,
            'events' => $this->selectedEvents,
            'is_active' => $this->isActive,
            'name' => $this->name ?: null,
            'description' => $this->description ?: null,
        ];

        if ($this->editingWebhook) {
            $this->editingWebhook->update($data);
            $this->dispatch('notify', ['type' => 'success', 'message' => 'Webhook berhasil diperbarui']);
        } else {
            $data['created_by'] = Auth::id();
            Webhook::create($data);
            $this->dispatch('notify', ['type' => 'success', 'message' => 'Webhook berhasil dibuat']);
        }

        $this->showModal = false;
        $this->resetForm();
    }

    public function confirmDelete(Webhook $webhook): void
    {
        $this->deletingWebhook = $webhook;
        $this->showDeleteModal = true;
    }

    public function deleteWebhook(): void
    {
        $this->deletingWebhook->delete();
        $this->showDeleteModal = false;
        $this->deletingWebhook = null;
        $this->dispatch('notify', ['type' => 'success', 'message' => 'Webhook berhasil dihapus']);
    }

    public function toggleActive(Webhook $webhook): void
    {
        $webhook->update(['is_active' => ! $webhook->is_active]);
        $this->dispatch('notify', [
            'type' => 'success',
            'message' => 'Webhook '.($webhook->is_active ? 'dinonaktifkan' : 'diaktifkan'),
        ]);
    }

    private function resetForm(): void
    {
        $this->url = '';
        $this->secret = '';
        $this->name = '';
        $this->description = '';
        $this->selectedEvents = [];
        $this->isActive = true;
        $this->editingWebhook = null;
        $this->deletingWebhook = null;
    }

    public function generateSecret(): void
    {
        $this->secret = bin2hex(random_bytes(16));
    }
}
