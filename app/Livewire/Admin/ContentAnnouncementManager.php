<?php

namespace App\Livewire\Admin;

use App\Livewire\AdminComponent;
use App\Models\ContentAnnouncement;

class ContentAnnouncementManager extends AdminComponent
{
    protected string $pageTitle = 'Content Updates';
    protected string $pageHeader = 'Content Updates';

    public ?int $editingId = null;
    public string $section = 'coming_next';
    public string $title = '';
    public string $description = '';
    public string $badge = '';
    public string $action_url = '';
    public string $available_on = '';
    public bool $is_active = true;
    public int $sort_order = 0;

    protected function rules(): array
    {
        return [
            'section' => 'required|in:new_this_week,recently_added,coming_next',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:2000',
            'badge' => 'nullable|string|max:60',
            'action_url' => 'nullable|string|max:255',
            'available_on' => 'nullable|date',
            'sort_order' => 'integer|min:0|max:9999',
            'is_active' => 'boolean',
        ];
    }

    public function save(): void
    {
        $this->validate();
        ContentAnnouncement::updateOrCreate(
            ['id' => $this->editingId],
            [
                'section' => $this->section,
                'title' => trim($this->title),
                'description' => trim($this->description) ?: null,
                'badge' => trim($this->badge) ?: null,
                'action_url' => trim($this->action_url) ?: null,
                'available_on' => $this->available_on ?: null,
                'is_active' => $this->is_active,
                'sort_order' => $this->sort_order,
            ]
        );
        $this->resetForm();
        session()->flash('success', 'Content update saved.');
    }

    public function edit(int $id): void
    {
        $item = ContentAnnouncement::findOrFail($id);
        $this->editingId = $item->id;
        $this->section = $item->section;
        $this->title = $item->title;
        $this->description = $item->description ?? '';
        $this->badge = $item->badge ?? '';
        $this->action_url = $item->action_url ?? '';
        $this->available_on = $item->available_on?->format('Y-m-d') ?? '';
        $this->is_active = (bool) $item->is_active;
        $this->sort_order = (int) $item->sort_order;
    }

    public function toggle(int $id): void
    {
        $item = ContentAnnouncement::findOrFail($id);
        $item->update(['is_active' => ! $item->is_active]);
    }

    public function delete(int $id): void
    {
        ContentAnnouncement::findOrFail($id)->delete();
        $this->resetForm();
    }

    public function resetForm(): void
    {
        $this->editingId = null;
        $this->section = 'coming_next';
        $this->title = '';
        $this->description = '';
        $this->badge = '';
        $this->action_url = '';
        $this->available_on = '';
        $this->is_active = true;
        $this->sort_order = 0;
        $this->resetErrorBag();
    }

    protected function getViewData(): array
    {
        return [
            'items' => ContentAnnouncement::orderBy('section')->orderBy('sort_order')->orderByDesc('created_at')->get(),
        ];
    }
}
