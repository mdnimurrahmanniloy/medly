<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use League\Flysystem\Config;
use League\Flysystem\FileAttributes;
use League\Flysystem\FilesystemAdapter;
use League\Flysystem\UnableToReadFile;

// Keeps uploaded files in the stored_files table instead of a folder.
// Needed on hosts that empty their folders at every deployment.
// Turn it on with FILESYSTEM_DISK=database in the environment.
class DatabaseFileAdapter implements FilesystemAdapter
{
    public function fileExists(string $path): bool
    {
        return $this->table()->where('path', $path)->exists();
    }

    public function directoryExists(string $path): bool
    {
        return $this->inFolder($path)->exists();
    }

    public function write(string $path, string $contents, Config $config): void
    {
        $this->table()->updateOrInsert(['path' => $path], [
            // base64 keeps the file as plain text, so any database can hold it safely.
            'contents' => base64_encode($contents),
            'mime_type' => (new \finfo(FILEINFO_MIME_TYPE))->buffer($contents) ?: 'application/octet-stream',
            'size' => strlen($contents),
            'updated_at' => now(),
        ]);
    }

    public function writeStream(string $path, $contents, Config $config): void
    {
        $this->write($path, stream_get_contents($contents), $config);
    }

    public function read(string $path): string
    {
        return base64_decode($this->find($path, 'contents')->contents);
    }

    public function readStream(string $path)
    {
        $stream = fopen('php://temp', 'w+b');
        fwrite($stream, $this->read($path));
        rewind($stream);

        return $stream;
    }

    public function delete(string $path): void
    {
        $this->table()->where('path', $path)->delete();
    }

    public function deleteDirectory(string $path): void
    {
        $this->inFolder($path)->delete();
    }

    public function createDirectory(string $path, Config $config): void
    {
        // Nothing to do: a folder is only the first part of a file's path.
    }

    public function setVisibility(string $path, string $visibility): void
    {
        // Nothing to do: these files are always private.
    }

    public function visibility(string $path): FileAttributes
    {
        return new FileAttributes($path, null, 'private');
    }

    public function mimeType(string $path): FileAttributes
    {
        return new FileAttributes($path, null, null, null, $this->find($path, 'mime_type')->mime_type);
    }

    public function lastModified(string $path): FileAttributes
    {
        return new FileAttributes($path, null, null, strtotime($this->find($path, 'updated_at')->updated_at));
    }

    public function fileSize(string $path): FileAttributes
    {
        return new FileAttributes($path, (int) $this->find($path, 'size')->size);
    }

    public function listContents(string $path, bool $deep): iterable
    {
        foreach ($this->inFolder($path)->get(['path', 'size']) as $file) {
            yield new FileAttributes($file->path, (int) $file->size);
        }
    }

    public function move(string $source, string $destination, Config $config): void
    {
        $this->copy($source, $destination, $config);
        $this->delete($source);
    }

    public function copy(string $source, string $destination, Config $config): void
    {
        $this->write($destination, $this->read($source), $config);
    }

    private function table()
    {
        return DB::table('stored_files');
    }

    private function inFolder(string $path)
    {
        return $path === '' ? $this->table() : $this->table()->where('path', 'like', rtrim($path, '/') . '/%');
    }

    private function find(string $path, string $column): object
    {
        return $this->table()->where('path', $path)->first([$column])
            ?? throw UnableToReadFile::fromLocation($path, 'The file is not in the database.');
    }
}
