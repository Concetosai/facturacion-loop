<?php

namespace FilacheckPro\Concerns;

trait ReadsProConfig
{
    private function proConfig(string $key, mixed $default = null): mixed
    {
        try {
            return config("filacheck-pro.{$key}", $default);
        } catch (\Throwable) {
            static $config = null;

            if ($config === null) {
                $configPath = getcwd().'/config/filacheck-pro.php';
                $config = file_exists($configPath) ? require $configPath : [];
            }

            $parts = explode('.', $key);
            $value = $config;

            foreach ($parts as $part) {
                if (! is_array($value) || ! array_key_exists($part, $value)) {
                    return $default;
                }

                $value = $value[$part];
            }

            return $value;
        }
    }
}
