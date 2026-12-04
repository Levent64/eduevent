<?php
class Storage {
    private $file;

    public function __construct($file = null) {
        $this->file = $file ?? __DIR__ . '/users.json';
    }

    public function read() {
        if (!file_exists($this->file)) return [];
        $data = file_get_contents($this->file);
        return json_decode($data, true) ?: [];
    }

    public function write($data) {
        return file_put_contents(
            $this->file,
            json_encode($data, JSON_PRETTY_PRINT),
            LOCK_EX
        ) !== false;
    }
}
