<?php

namespace App\Monitoring;

use Illuminate\Support\Facades\Log;

class ContainerMemoryCollector
{
    public function __construct(
        private readonly string $procCgroupPath = '/proc/self/cgroup',
        private readonly string $mountInfoPath = '/proc/self/mountinfo'
    ) {}

    public function collect(): ?int
    {
        $memberships = $this->readMemberships();
        $mounts = $this->readMounts();

        if ($memberships === [] || $mounts === []) {
            return $this->unavailable('cgroup membership or mount information is unavailable');
        }

        foreach ($memberships as $membership) {
            foreach ($mounts as $mount) {
                if ($membership['version'] !== $mount['version']) {
                    continue;
                }

                $directory = $this->resolveCgroupDirectory(
                    $membership['path'],
                    $mount['root'],
                    $mount['point']
                );

                if ($directory === null) {
                    continue;
                }

                $filename = $membership['version'] === 'v2'
                    ? 'memory.current'
                    : 'memory.usage_in_bytes';
                $path = rtrim($directory, '/').'/'.$filename;

                if (! is_readable($path)) {
                    continue;
                }

                $contents = @file_get_contents($path);

                if (! is_string($contents)) {
                    continue;
                }

                $value = trim($contents);

                if (preg_match('/\A\d+\z/', $value) !== 1) {
                    continue;
                }

                $memoryBytes = filter_var($value, FILTER_VALIDATE_INT);

                if ($memoryBytes !== false) {
                    return $memoryBytes;
                }
            }
        }

        return $this->unavailable('no readable numeric memory file was found');
    }

    /**
     * @return list<array{version: string, path: string}>
     */
    private function readMemberships(): array
    {
        $contents = $this->readFile($this->procCgroupPath);

        if ($contents === null) {
            return [];
        }

        $memberships = [];

        foreach (preg_split('/\r?\n/', $contents) ?: [] as $line) {
            $parts = explode(':', $line, 3);

            if (count($parts) !== 3 || ! str_starts_with($parts[2], '/')) {
                continue;
            }

            if ($parts[0] === '0' && $parts[1] === '') {
                $memberships[] = ['version' => 'v2', 'path' => $parts[2]];

                continue;
            }

            if (in_array('memory', explode(',', $parts[1]), true)) {
                $memberships[] = ['version' => 'v1', 'path' => $parts[2]];
            }
        }

        return $memberships;
    }

    /**
     * @return list<array{version: string, root: string, point: string}>
     */
    private function readMounts(): array
    {
        $contents = $this->readFile($this->mountInfoPath);

        if ($contents === null) {
            return [];
        }

        $mounts = [];

        foreach (preg_split('/\r?\n/', $contents) ?: [] as $line) {
            $parts = explode(' - ', $line, 2);

            if (count($parts) !== 2) {
                continue;
            }

            $mountFields = preg_split('/\s+/', trim($parts[0])) ?: [];
            $filesystemFields = preg_split('/\s+/', trim($parts[1])) ?: [];

            if (count($mountFields) < 5 || count($filesystemFields) < 3) {
                continue;
            }

            $filesystem = $filesystemFields[0];
            $source = $filesystemFields[1];
            $options = $filesystemFields[2];

            if ($filesystem === 'cgroup2') {
                $version = 'v2';
            } elseif (
                $filesystem === 'cgroup'
                && preg_match('/(?:^|,)memory(?:,|$)/', $options.','.$source) === 1
            ) {
                $version = 'v1';
            } else {
                continue;
            }

            $mounts[] = [
                'version' => $version,
                'root' => $this->unescapeMountInfoPath($mountFields[3]),
                'point' => $this->unescapeMountInfoPath($mountFields[4]),
            ];
        }

        return $mounts;
    }

    private function resolveCgroupDirectory(string $membership, string $root, string $point): ?string
    {
        $root = rtrim($root, '/') ?: '/';
        $membership = rtrim($membership, '/') ?: '/';

        if ($root === '/') {
            $relativePath = ltrim($membership, '/');
        } elseif ($membership === $root) {
            $relativePath = '';
        } elseif (str_starts_with($membership, $root.'/')) {
            $relativePath = substr($membership, strlen($root) + 1);
        } else {
            return null;
        }

        return rtrim($point, '/').'/'.ltrim($relativePath, '/');
    }

    private function readFile(string $path): ?string
    {
        if (! is_readable($path)) {
            return null;
        }

        $contents = @file_get_contents($path);

        return is_string($contents) ? $contents : null;
    }

    private function unescapeMountInfoPath(string $path): string
    {
        return preg_replace_callback(
            '/\\\\([0-7]{3})/',
            static fn (array $match): string => chr(octdec($match[1])),
            $path
        ) ?? $path;
    }

    private function unavailable(string $reason): null
    {
        Log::warning('Unable to collect container memory from cgroups.', [
            'reason' => $reason,
        ]);

        return null;
    }
}
