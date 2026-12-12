package org.unmaskedculture.kinto;

import static androidx.test.espresso.Espresso.onView;
import static androidx.test.espresso.action.ViewActions.click;
import static androidx.test.espresso.assertion.ViewAssertions.doesNotExist;
import static androidx.test.espresso.assertion.ViewAssertions.matches;
import static androidx.test.espresso.matcher.RootMatchers.isDialog;
import static androidx.test.espresso.matcher.ViewMatchers.isDisplayed;
import static androidx.test.espresso.matcher.ViewMatchers.withId;
import static org.junit.Assert.assertEquals;
import static org.junit.Assert.assertNull;

import android.app.Activity;
import android.app.Instrumentation;
import android.content.Intent;
import android.content.IntentFilter;
import android.content.SharedPreferences;
import androidx.test.ext.junit.runners.AndroidJUnit4;
import androidx.test.platform.app.InstrumentationRegistry;
import com.google.android.play.core.appupdate.testing.FakeAppUpdateManager;
import com.google.android.play.core.install.model.InstallErrorCode;
import java.util.concurrent.TimeUnit;
import org.junit.After;
import org.junit.Before;
import org.junit.Test;
import org.junit.runner.RunWith;

@RunWith(AndroidJUnit4.class)
public class PlayUpdatePromptTest {
    private final Instrumentation runner = InstrumentationRegistry.getInstrumentation();
    private MainActivity activity;
    private FakeAppUpdateManager play;
    private PlayUpdatePrompt prompt;
    private SharedPreferences preferences;
    private int installed;

    @Before public void launch() throws Exception {
        Intent launch = new Intent(runner.getTargetContext(), MainActivity.class);
        launch.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_CLEAR_TASK);
        activity = (MainActivity) runner.startActivitySync(launch);
        runner.waitForIdleSync();
        installed = activity.getPackageManager().getPackageInfo(activity.getPackageName(), 0).versionCode;
        preferences = activity.getSharedPreferences("play_updates", 0);
        preferences.edit().clear().commit();
        play = new FakeAppUpdateManager(activity);
        prompt = new PlayUpdatePrompt(activity, play);
    }

    @After public void finish() {
        runner.runOnMainSync(() -> {
            prompt.close();
            activity.finish();
        });
        preferences.edit().clear().commit();
    }

    private void check() {
        runner.runOnMainSync(prompt::check);
        runner.waitForIdleSync();
    }

    @Test public void currentOlderAndUnavailableReleasesStayQuiet() {
        play.setUpdateNotAvailable();
        check();
        onView(withId(R.id.update_now)).check(doesNotExist());
        play.setUpdateAvailable(installed);
        check();
        onView(withId(R.id.update_now)).check(doesNotExist());
        play.setUpdateAvailable(installed - 1);
        check();
        onView(withId(R.id.update_now)).check(doesNotExist());
        play.setInstallErrorCode(InstallErrorCode.ERROR_API_NOT_AVAILABLE);
        check();
        onView(withId(R.id.update_now)).check(doesNotExist());
    }

    @Test public void laterOnlySnoozesTheOfferedRelease() {
        play.setUpdateAvailable(installed + 1);
        check();
        check();
        onView(withId(R.id.update_later)).inRoot(isDialog()).perform(click());
        check();
        onView(withId(R.id.update_now)).check(doesNotExist());
        preferences.edit().putLong("dismissed_at", System.currentTimeMillis() - TimeUnit.HOURS.toMillis(25)).commit();
        check();
        onView(withId(R.id.update_later)).inRoot(isDialog()).perform(click());
        play.setUpdateAvailable(installed + 2);
        check();
        onView(withId(R.id.update_now)).inRoot(isDialog()).check(matches(isDisplayed()));
    }

    @Test public void updateOpensKintoListingAndDoesNotLoop() throws Exception {
        String listing = "https://play.google.com/store/apps/details?id=org.unmaskedculture.kinto";
        assertEquals(listing, prompt.listingIntent(true).getDataString());
        assertEquals("com.android.vending", prompt.listingIntent(true).getPackage());
        assertEquals(listing, prompt.listingIntent(false).getDataString());
        assertNull(prompt.listingIntent(false).getPackage());
        IntentFilter filter = new IntentFilter(Intent.ACTION_VIEW);
        filter.addDataScheme("https");
        filter.addDataAuthority("play.google.com", null);
        Instrumentation.ActivityMonitor monitor = runner.addMonitor(filter,
                new Instrumentation.ActivityResult(Activity.RESULT_OK, null), true);
        try {
            play.setUpdateAvailable(installed + 1);
            check();
            onView(withId(R.id.update_now)).inRoot(isDialog()).check(matches(isDisplayed()));
            onView(withId(R.id.update_now)).inRoot(isDialog()).perform(click());
            assertEquals(1, monitor.getHits());
            check();
            onView(withId(R.id.update_now)).check(doesNotExist());
        } finally {
            runner.removeMonitor(monitor);
        }
    }
}
