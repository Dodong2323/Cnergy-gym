# PowerShell script to schedule automatic expiry checks
# Run this script as Administrator to set up the scheduled task

param(
    [string]$Action = "create"  # create, remove, or run
)

$TaskName = "GymExpiryChecker"
$ScriptPath = "C:\Users\uygua\gym\run_expiry_check.bat"
$Description = "Automatically checks and updates expired gym subscriptions"

switch ($Action.ToLower()) {
    "create" {
        Write-Host "Creating scheduled task: $TaskName" -ForegroundColor Green
        
        # Create the scheduled task
        $Action = New-ScheduledTaskAction -Execute $ScriptPath
        $Trigger = New-ScheduledTaskTrigger -Once -At (Get-Date) -RepetitionInterval (New-TimeSpan -Hours 6) -RepetitionDuration (New-TimeSpan -Days 365)
        $Settings = New-ScheduledTaskSettingsSet -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries -StartWhenAvailable
        $Principal = New-ScheduledTaskPrincipal -UserId "SYSTEM" -LogonType ServiceAccount -RunLevel Highest
        
        Register-ScheduledTask -TaskName $TaskName -Action $Action -Trigger $Trigger -Settings $Settings -Principal $Principal -Description $Description
        
        Write-Host "Scheduled task created successfully!" -ForegroundColor Green
        Write-Host "The task will run every 6 hours starting from now." -ForegroundColor Yellow
    }
    
    "remove" {
        Write-Host "Removing scheduled task: $TaskName" -ForegroundColor Red
        
        try {
            Unregister-ScheduledTask -TaskName $TaskName -Confirm:$false
            Write-Host "Scheduled task removed successfully!" -ForegroundColor Green
        }
        catch {
            Write-Host "Error removing task: $($_.Exception.Message)" -ForegroundColor Red
        }
    }
    
    "run" {
        Write-Host "Running expiry check manually..." -ForegroundColor Yellow
        & $ScriptPath
    }
    
    "status" {
        Write-Host "Checking task status..." -ForegroundColor Yellow
        
        try {
            $Task = Get-ScheduledTask -TaskName $TaskName -ErrorAction Stop
            $TaskInfo = Get-ScheduledTaskInfo -TaskName $TaskName
            
            Write-Host "Task Name: $($Task.TaskName)" -ForegroundColor Green
            Write-Host "State: $($Task.State)" -ForegroundColor Green
            Write-Host "Last Run: $($TaskInfo.LastRunTime)" -ForegroundColor Green
            Write-Host "Last Result: $($TaskInfo.LastTaskResult)" -ForegroundColor Green
            Write-Host "Next Run: $($TaskInfo.NextRunTime)" -ForegroundColor Green
        }
        catch {
            Write-Host "Task not found or error: $($_.Exception.Message)" -ForegroundColor Red
        }
    }
    
    default {
        Write-Host "Usage: .\schedule_expiry_check.ps1 -Action [create|remove|run|status]" -ForegroundColor Yellow
        Write-Host ""
        Write-Host "Actions:" -ForegroundColor Cyan
        Write-Host "  create  - Create a new scheduled task (runs every 6 hours)" -ForegroundColor White
        Write-Host "  remove  - Remove the scheduled task" -ForegroundColor White
        Write-Host "  run     - Run the expiry check manually" -ForegroundColor White
        Write-Host "  status  - Check the status of the scheduled task" -ForegroundColor White
        Write-Host ""
        Write-Host "Examples:" -ForegroundColor Cyan
        Write-Host "  .\schedule_expiry_check.ps1 -Action create" -ForegroundColor White
        Write-Host "  .\schedule_expiry_check.ps1 -Action status" -ForegroundColor White
        Write-Host "  .\schedule_expiry_check.ps1 -Action run" -ForegroundColor White
    }
}

Write-Host ""
Write-Host "Script completed." -ForegroundColor Green




