<?php

/**
 * AIMage configuration.
 *
 * Merged into `cms.settings.aIMage`. Everything here is overridable from
 * `core/custom/config/cms/settings.php`; secrets belong in the environment or
 * in the per-user key store (see Support\ApiKeys), never in this file.
 */
return [
    /** Master switch. Off means the module is not registered and the routes do not exist. */
    'enable' => true,

    'gateway' => [
        /** Canonical prefix of the ai.artur.work gateway. No trailing slash. */
        'base_url' => env('AIMAGE_BASE_URL', 'https://ai.artur.work/api/v1'),

        /**
         * The site-wide fallback key, used when a manager has not set their own.
         * Prefer the environment over a settings row: a database dump is a routine
         * artefact and an API key must not travel with it.
         */
        'key' => env('AIMAGE_API_KEY'),

        /** Seconds. A single gateway call, not a whole job. */
        'timeout' => 120,
        'connect_timeout' => 10,

        /** How long GET /models is cached. The endpoint itself is hourly-cached upstream. */
        'catalog_ttl' => 3600,
    ],

    /**
     * Optional parts of the workbench, off unless a site turns them on.
     *
     * A feature behind a flag is off in the interface *and* at the endpoint.
     * Hiding a button while the route it calls still answers is not a switch,
     * it is a decoration.
     */
    /*
    |--------------------------------------------------------------------------
    | MCP (AI agents)
    |--------------------------------------------------------------------------
    |
    | With evolution-cms/emcp installed, the workbench is offered to agents as
    | aimage.* tools on the eMCP server named here. The agent acts as the manager
    | whose token it holds: same permission, key, file scope and job ownership.
    |
    */
    'mcp' => [
        'enabled' => (bool) env('AIMAGE_MCP', true),
        'server' => env('AIMAGE_MCP_SERVER', 'content'),
    ],

    'features' => [
        /**
         * The microphone and the read-aloud button.
         *
         * Off by default: both send audio to the gateway, both cost money per
         * use, and dictating into a manager is a choice a site should make
         * rather than inherit. `AIMAGE_VOICE=1` in the environment turns them
         * on, as does a `features.voice` override in the site's settings.
         */
        'voice' => (bool) env('AIMAGE_VOICE', false),
    ],

    'defaults' => [
        /** The planner. Must be a model whose actions include respondChat. */
        'text_model' => env('AIMAGE_TEXT_MODEL', 'claude-sonnet-5'),
        /**
         * The upscaler. `Qubico/image-toolkit` (x2/x4), or `recraft-crisp-upscale` /
         * `recraft-creative-upscale`, which receive the image bytes directly.
         */
        'upscale_model' => env('AIMAGE_UPSCALE_MODEL', 'Qubico/image-toolkit'),
        /** The generator. Must be a model whose actions include textToImage. */
        'image_model' => env('AIMAGE_IMAGE_MODEL', 'gpt-image-1'),
        /** Speech to text, for the microphone button. */
        'voice_model' => env('AIMAGE_VOICE_MODEL', 'whisper-1'),
        /** Text to speech, for reading answers back. Empty disables the feature. */
        'speech_model' => env('AIMAGE_SPEECH_MODEL', 'gpt-4o-mini-tts'),
        'speech_voice' => env('AIMAGE_SPEECH_VOICE', 'alloy'),
    ],

    'privacy' => [
        /**
         * Keep sources and results private at the gateway (docs: "Asset contract").
         * Sources are sent as files and never get a public URL there; results come
         * back as signed links that expire, which the worker downloads at once.
         * Turn off only if something outside this package needs the gateway's
         * public result URLs.
         */
        'private' => (bool) env('AIMAGE_PRIVATE', true),
    ],

    'limits' => [
        /**
         * How long one worker slice may spend on a job before handing back.
         *
         * The CMS worker runs one task per invocation and the scheduler fires
         * it every minute, so this is effectively how much of each minute a
         * batch may own. Keep it comfortably under 60 so the worker is free
         * again before the next tick, and far under the task lease so a slice
         * can never outlive its own claim.
         */
        'slice_seconds' => 45,

        /** How many batches may be in flight at once, across every manager. */
        'parallelism' => 3,

        /** Hard ceiling on images one job may produce, whatever the plan says. */
        'max_images_per_job' => 200,
        /** Hard ceiling on steps one job may hold. */
        'max_steps_per_job' => 400,
        /** Tries of a step before it is marked failed, and of a planner call before the job asks the manager. */
        'max_attempts' => 4,
        /** Planner turns one job may spend before it must either act or ask. */
        'max_planner_turns' => 12,
        /** Estimated euro cost above which a job waits for explicit approval. */
        'approval_threshold_eur' => 5.0,
    ],

    'files' => [
        /**
         * Written results land here, relative to the write root.
         *
         * The write root is the narrower of the manager's file-manager root
         * and the image browser's root (`rb_base_dir`, `assets/` by default),
         * so a confined manager gets this folder inside their own area and an
         * unconfined one gets it inside `assets/`. Those are two different
         * settings and they routinely disagree: a folder outside the browser's
         * root holds files nobody can insert from the *Insert image* dialog.
         *
         * See `Support\ImageScope::resolveWriteFolder()`.
         */
        'output_folder' => 'aimage',
        /**
         * Whether a result may overwrite the file it was derived from.
         * Off — the default — writes a sibling and leaves the original alone.
         */
        'allow_overwrite' => false,
        /** Extensions a result may be written with. Intersected with the CMS `upload_images` list. */
        'allowed_extensions' => ['jpg', 'jpeg', 'png', 'webp', 'gif'],
        /** Bytes. A result larger than this is refused rather than written. */
        'max_result_bytes' => 32 * 1024 * 1024,
    ],
];
