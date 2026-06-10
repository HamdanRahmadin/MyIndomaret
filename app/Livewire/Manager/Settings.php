<?php

namespace App\Livewire\Manager;

use Livewire\Component;
use App\Models\Setting;
use Livewire\Attributes\Title;

#[Title('Pengaturan POS - My Indomaret')]
class Settings extends Component
{
    public int $scanner_fps;
    public int $scanner_box_width;
    public int $scanner_box_height;
    public int $scanner_cooldown;
    public bool $scanner_beep;
    public bool $allow_username_login;

    protected array $rules = [
        'scanner_fps' => 'required|integer|between:1,60',
        'scanner_box_width' => 'required|integer|between:100,800',
        'scanner_box_height' => 'required|integer|between:50,600',
        'scanner_cooldown' => 'required|integer|between:0,10000',
        'scanner_beep' => 'boolean',
        'allow_username_login' => 'boolean',
    ];

    protected array $validationAttributes = [
        'scanner_fps' => 'Scanner FPS',
        'scanner_box_width' => 'Lebar Kotak Scan',
        'scanner_box_height' => 'Tinggi Kotak Scan',
        'scanner_cooldown' => 'Jeda Scan Ulang',
        'scanner_beep' => 'Bunyi Bip',
        'allow_username_login' => 'Izinkan Login Username',
    ];

    public function mount()
    {
        $this->scanner_fps = (int)Setting::get('scanner_fps', 20);
        $this->scanner_box_width = (int)Setting::get('scanner_box_width', 400);
        $this->scanner_box_height = (int)Setting::get('scanner_box_height', 200);
        $this->scanner_cooldown = (int)Setting::get('scanner_cooldown', 3000);
        $this->scanner_beep = (bool)Setting::get('scanner_beep', true);
        $this->allow_username_login = (bool)Setting::get('allow_username_login', true);
    }

    public function save()
    {
        $this->validate();

        Setting::set('scanner_fps', $this->scanner_fps);
        Setting::set('scanner_box_width', $this->scanner_box_width);
        Setting::set('scanner_box_height', $this->scanner_box_height);
        Setting::set('scanner_cooldown', $this->scanner_cooldown);
        Setting::set('scanner_beep', $this->scanner_beep);
        Setting::set('allow_username_login', $this->allow_username_login);

        session()->flash('success', 'Pengaturan sistem berhasil diperbarui.');
    }

    public function render()
    {
        return view('livewire.manager.settings')->layout('layouts.app');
    }
}
