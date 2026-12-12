package org.unmaskedculture.kinto;

import android.app.Dialog;
import android.content.ActivityNotFoundException;
import android.content.Intent;
import android.content.SharedPreferences;
import android.content.pm.PackageManager;
import android.graphics.Color;
import android.graphics.drawable.ColorDrawable;
import android.net.Uri;
import android.view.ViewGroup;
import android.view.Window;
import android.widget.Toast;
import androidx.appcompat.app.AppCompatActivity;
import androidx.core.content.pm.PackageInfoCompat;
import androidx.lifecycle.Lifecycle;
import com.google.android.play.core.appupdate.AppUpdateManager;
import com.google.android.play.core.install.model.UpdateAvailability;
import java.util.concurrent.TimeUnit;

/** Checks the device's actual Play rollout, independently of hosted web releases. */
final class PlayUpdatePrompt {
    private static final long QUIET_PERIOD = TimeUnit.DAYS.toMillis(1);
    private final AppCompatActivity activity;
    private final AppUpdateManager manager;
    private final SharedPreferences preferences;
    private Dialog dialog;

    PlayUpdatePrompt(AppCompatActivity activity, AppUpdateManager manager) {
        this.activity = activity;
        this.manager = manager;
        preferences = activity.getSharedPreferences("play_updates", 0);
    }

    void check() {
        if (dialog != null) return;
        // The activity-scoped listener detaches on stop. Failed checks should
        // never delay startup or show an error when Play is offline.
        manager.getAppUpdateInfo().addOnSuccessListener(activity, info -> {
            if (info.updateAvailability() != UpdateAvailability.UPDATE_AVAILABLE
                    || activity.isFinishing() || activity.isDestroyed() || dialog != null
                    || !activity.getLifecycle().getCurrentState().isAtLeast(Lifecycle.State.RESUMED)) return;
            int version = info.availableVersionCode();
            try {
                long installed = PackageInfoCompat.getLongVersionCode(
                        activity.getPackageManager().getPackageInfo(activity.getPackageName(), 0));
                if (version <= installed) return;
            } catch (PackageManager.NameNotFoundException ignored) {
                return;
            }
            long elapsed = System.currentTimeMillis() - preferences.getLong("dismissed_at", 0);
            if (preferences.getInt("version", -1) == version && elapsed >= 0 && elapsed < QUIET_PERIOD) return;
            show(version);
        });
    }

    private void show(int version) {
        dialog = new Dialog(activity);
        dialog.requestWindowFeature(Window.FEATURE_NO_TITLE);
        dialog.setContentView(R.layout.play_update_prompt);
        dialog.setTitle(R.string.update_title);
        Window window = dialog.getWindow();
        window.setBackgroundDrawable(new ColorDrawable(Color.TRANSPARENT));
        window.setDimAmount(0.48f);
        dialog.setCanceledOnTouchOutside(true);
        dialog.setOnCancelListener(ignored -> snooze(version));
        dialog.setOnDismissListener(ignored -> dialog = null);
        dialog.findViewById(R.id.update_later).setOnClickListener(view -> dialog.cancel());
        dialog.findViewById(R.id.update_now).setOnClickListener(view -> {
            if (launch(listingIntent(true)) || launch(listingIntent(false))) {
                // Returning from Play before the installation completes must
                // not immediately reopen the prompt.
                snooze(version);
                dialog.dismiss();
            } else {
                Toast.makeText(activity, R.string.update_unavailable, Toast.LENGTH_LONG).show();
            }
        });
        dialog.show();
        int maxWidth = Math.round(400 * activity.getResources().getDisplayMetrics().density);
        int available = activity.getWindow().getDecorView().getWidth();
        if (available > 0) window.setLayout(Math.min(maxWidth, Math.round(available * 0.9f)),
                ViewGroup.LayoutParams.WRAP_CONTENT);
    }

    Intent listingIntent(boolean usePlayStore) {
        Uri listing = Uri.parse("https://play.google.com/store/apps/details").buildUpon()
                .appendQueryParameter("id", activity.getPackageName()).build();
        Intent intent = new Intent(Intent.ACTION_VIEW, listing);
        if (usePlayStore) intent.setPackage("com.android.vending");
        return intent;
    }

    private boolean launch(Intent intent) {
        try {
            activity.startActivity(intent);
            return true;
        } catch (ActivityNotFoundException | SecurityException unavailable) {
            return false;
        }
    }

    private void snooze(int version) {
        preferences.edit().putInt("version", version)
                .putLong("dismissed_at", System.currentTimeMillis()).apply();
    }

    void close() {
        if (dialog != null) dialog.dismiss();
    }
}
