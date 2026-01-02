<?php

namespace App\Jobs;


use App\Events\Admin\JobFailedEvent;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use App\Mail\RegistrationInvite;
use Exception;
use Illuminate\Support\Facades\Log;


class SendRegistrationInvite implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    protected $email;
    public $admin;
    public function __construct($email)
    {
        $this->email=$email;
        // $this->admin = $admin;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $oneTimeUrl = URL::temporarySignedRoute(
            'registration-form', 
            now()->addMinutes(40),
        );
        try {
            Mail::to($this->email)->send(new RegistrationInvite($oneTimeUrl, $this->email));
        } catch (Exception $e) {
            Log::error('Email sending failed: ' . $e->getMessage());
            throw $e;
        }
    }
    public function failed(Exception $exception)
{
    // Send user notification of failure, etc...
    event(new JobFailedEvent('Sending invite email to user has failed.'));
}
}
