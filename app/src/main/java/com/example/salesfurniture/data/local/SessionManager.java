package com.example.salesfurniture.data.local;

import android.content.Context;
import android.content.SharedPreferences;

import com.example.salesfurniture.data.model.User;

public class SessionManager {
    private static final String PREF_NAME = "sales_furniture_prefs";
    private static final String KEY_TOKEN = "auth_token";
    private static final String KEY_USER_ID = "user_id";
    private static final String KEY_USER_NAME = "user_name";
    private static final String KEY_USER_EMAIL = "user_email";
    private static final String KEY_USER_ROLE = "user_role";
    private static final String KEY_USER_AVATAR = "user_avatar";
    private static final String KEY_ACTIVE_SHIFT_ID = "active_shift_id";

    private final SharedPreferences prefs;

    public SessionManager(Context context) {
        this.prefs = context.getApplicationContext().getSharedPreferences(PREF_NAME, Context.MODE_PRIVATE);
    }

    public void saveAuthSession(String token, User user) {
        SharedPreferences.Editor editor = prefs.edit();
        editor.putString(KEY_TOKEN, token);
        if (user != null) {
            editor.putString(KEY_USER_ID, user.getId());
            editor.putString(KEY_USER_NAME, user.getName());
            editor.putString(KEY_USER_EMAIL, user.getEmail());
            editor.putString(KEY_USER_ROLE, user.getRole());
            editor.putString(KEY_USER_AVATAR, user.getAvatarUrl());
        }
        editor.apply();
    }

    public String getToken() {
        return prefs.getString(KEY_TOKEN, null);
    }

    public User getUser() {
        String id = prefs.getString(KEY_USER_ID, null);
        if (id == null) return null;
        String name = prefs.getString(KEY_USER_NAME, "Staff User");
        String email = prefs.getString(KEY_USER_EMAIL, "");
        String role = prefs.getString(KEY_USER_ROLE, "cashier");
        String avatar = prefs.getString(KEY_USER_AVATAR, "");
        User user = new User(id, name, email, role);
        user.setAvatarUrl(avatar);
        return user;
    }

    public String getUserRole() {
        return prefs.getString(KEY_USER_ROLE, "cashier");
    }

    public void setActiveShiftId(String shiftId) {
        prefs.edit().putString(KEY_ACTIVE_SHIFT_ID, shiftId).apply();
    }

    public String getActiveShiftId() {
        return prefs.getString(KEY_ACTIVE_SHIFT_ID, null);
    }

    public boolean isLoggedIn() {
        return getToken() != null && !getToken().isEmpty();
    }

    public void clearSession() {
        prefs.edit().clear().apply();
    }
}
