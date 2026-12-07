<?php

// true if .env says this install is the premium edition
if (!function_exists("pmgr_premium")) {
    function pmgr_premium(): bool
    {
        return config("pmgr.edition") === "premium";
    }
}

// true only if the edition is premium AND that feature's code exists on disk
if (!function_exists("pmgr_has")) {
    function pmgr_has(string $feature): bool
    {
        if (!pmgr_premium()) {
            return false;
        }

        $class = config("pmgr.premium_features.{$feature}.controller");

        return $class && class_exists($class);
    }
}