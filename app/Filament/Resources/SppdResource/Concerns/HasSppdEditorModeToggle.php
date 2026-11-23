<?php

namespace App\Filament\Resources\SppdResource\Concerns;

use App\Livewire\SppdDocumentEditor;
use App\Models\Sppd;
use Filament\Actions\Action;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;

trait HasSppdEditorModeToggle
{
    #[Url(as: 'mode')]
    public string $editorMode = 'document';

    public function getMaxContentWidth(): Width|string|null
    {
        return $this->editorMode === 'document' ? Width::Full : Width::SevenExtraLarge;
    }

    public function toggleEditorMode(): void
    {
        $this->editorMode = $this->editorMode === 'document' ? 'form' : 'document';

        if ($this->editorMode === 'form' && $this->record instanceof Sppd) {
            $this->record->refresh();
            $this->fillForm();
        }
    }

    protected function isDocumentReadOnly(): bool
    {
        return false;
    }

    protected function makeEditorModeToggleAction(): Action
    {
        return Action::make('toggle_editor_mode')
            ->label(fn (): string => $this->editorMode === 'document'
                ? 'Mode Form'
                : 'Mode Surat (Live Edit)')
            ->icon(fn (): Heroicon => $this->editorMode === 'document'
                ? Heroicon::OutlinedTableCells
                : Heroicon::OutlinedDocumentText)
            ->color(fn (): string => $this->editorMode === 'document' ? 'gray' : 'primary')
            ->action(fn () => $this->toggleEditorMode());
    }

    public function content(Schema $schema): Schema
    {
        $sppdId = $this->record instanceof Sppd ? $this->record->id : null;

        return $schema
            ->components([
                Livewire::make(SppdDocumentEditor::class, [
                    'sppdId' => $sppdId,
                    'readOnly' => $this->isDocumentReadOnly(),
                ])
                    ->key('sppd-document-editor-'.($sppdId ?? 'new').'-'.($this->isDocumentReadOnly() ? 'view' : 'edit'))
                    ->visible(fn (): bool => $this->editorMode === 'document'),
                $this->getFormContentComponent()
                    ->visible(fn (): bool => $this->editorMode === 'form'),
            ]);
    }
}
