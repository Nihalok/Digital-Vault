<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\File;
use App\Models\Activity;
use CloudinaryLabs\CloudinaryLaravel\Facades\Cloudinary;

class FileController extends Controller
{
    private function logActivity($userId, $action, $details) {
        try {
            Activity::create([
                'user_id' => $userId,
                'action' => $action,
                'details' => $details,
            ]);
        } catch (\Exception $e) {
            \Log::error("Activity log failed: " . $e->getMessage());
        }
    }

    public function getAllFiles(Request $request)
    {
        try {
            $files = File::where('user_id', $request->user()->id)->orderBy('created_at', 'desc')->get();
            return response()->json(['success' => true, 'files' => $files]);
        } catch (\Exception $e) {
            \Log::error("Fetch Error: " . $e->getMessage());
            return response()->json(['success' => false, 'msg' => 'Vault Retrieval Error'], 500);
        }
    }

    public function searchFiles(Request $request)
    {
        try {
            $query = $request->input('query');
            if (!$query) {
                return response()->json(['success' => true, 'results' => []]);
            }

            $results = File::where('user_id', $request->user()->id)
                ->where('fileName', 'like', "%{$query}%")
                ->take(10)
                ->get();

            return response()->json(['success' => true, 'results' => $results]);
        } catch (\Exception $e) {
            \Log::error("Search Error: " . $e->getMessage());
            return response()->json(['success' => false, 'msg' => 'Search failed'], 500);
        }
    }

    public function getLogs(Request $request)
    {
        try {
            $logs = Activity::where('user_id', $request->user()->id)
                ->orderBy('created_at', 'desc')
                ->take(10)
                ->get();

            return response()->json(['success' => true, 'logs' => $logs]);
        } catch (\Exception $e) {
            \Log::error("Log Fetch Error: " . $e->getMessage());
            return response()->json(['success' => true, 'logs' => []]);
        }
    }

    public function createFolder(Request $request)
    {
        try {
            $folder = File::create([
                'user_id' => $request->user()->id,
                'fileName' => $request->fileName,
                'isFolder' => true,
                'parentId' => $request->parentId ?? 'root',
                'fileUrl' => '',
                'publicId' => ''
            ]);

            $this->logActivity($request->user()->id, 'CREATE_FOLDER', "Created folder: {$folder->fileName}");

            return response()->json(['success' => true, 'folder' => $folder]);
        } catch (\Exception $e) {
            \Log::error("Create Folder Error: " . $e->getMessage());
            return response()->json(['success' => false, 'msg' => 'Folder creation failed'], 500);
        }
    }

    public function uploadFile(Request $request)
    {
        try {
            if (!$request->hasFile('file')) {
                return response()->json(['success' => false, 'msg' => 'No file provided'], 400);
            }

            $uploadedFile = $request->file('file');
            
            // Upload to Cloudinary
            $cloudinaryResponse = Cloudinary::upload($uploadedFile->getRealPath(), [
                'folder' => 'vaulx'
            ]);

            $newFile = File::create([
                'user_id' => $request->user()->id,
                'fileName' => $uploadedFile->getClientOriginalName(),
                'fileUrl' => $cloudinaryResponse->getSecurePath(),
                'publicId' => $cloudinaryResponse->getPublicId(),
                'fileType' => $uploadedFile->getMimeType(),
                'fileSize' => number_format($uploadedFile->getSize() / 1024 / 1024, 2) . ' MB',
                'parentId' => $request->parentId ?? 'root',
                'isFolder' => false
            ]);

            $this->logActivity($request->user()->id, 'UPLOAD', "Uploaded file: {$newFile->fileName}");

            return response()->json(['success' => true, 'file' => $newFile], 200);
        } catch (\Exception $e) {
            \Log::error("Upload Error: " . $e->getMessage());
            return response()->json(['success' => false, 'msg' => 'Cloud Ingestion Failure.'], 500);
        }
    }

    public function moveFile(Request $request, $id)
    {
        try {
            $file = File::where('id', $id)->where('user_id', $request->user()->id)->first();

            if (!$file) {
                return response()->json(['success' => false, 'message' => 'File not found'], 404);
            }

            $file->parentId = $request->targetFolderId;
            $file->save();

            return response()->json(['success' => true, 'file' => $file]);
        } catch (\Exception $e) {
            \Log::error("Move file error: " . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Server Error'], 500);
        }
    }

    public function deleteFile(Request $request, $id)
    {
        try {
            $target = File::where('id', $id)->where('user_id', $request->user()->id)->first();

            if (!$target) {
                return response()->json(['success' => false, 'msg' => 'Item not found.'], 404);
            }

            $this->logActivity($request->user()->id, 'DELETE', "Purged item: {$target->fileName}");

            if ($target->isFolder) {
                $children = File::where('parentId', (string)$target->id)
                    ->where('user_id', $request->user()->id)
                    ->get();
                    
                foreach ($children as $child) {
                    if (!$child->isFolder && $child->publicId) {
                        try {
                            Cloudinary::destroy($child->publicId);
                        } catch (\Exception $e) {
                            \Log::error("Cloudinary delete error: " . $e->getMessage());
                        }
                    }
                    $child->delete();
                }
                $target->delete();
                return response()->json(['success' => true, 'msg' => 'Folder purged.']);
            }

            if ($target->publicId) {
                try {
                    Cloudinary::destroy($target->publicId);
                } catch (\Exception $e) {
                    \Log::error("Cloudinary delete error: " . $e->getMessage());
                }
            }
            $target->delete();

            return response()->json(['success' => true, 'msg' => 'File purged.']);
        } catch (\Exception $e) {
            \Log::error("DELETE ERROR: " . $e->getMessage());
            return response()->json(['success' => false, 'msg' => 'Server failed to purge item.'], 500);
        }
    }
}
