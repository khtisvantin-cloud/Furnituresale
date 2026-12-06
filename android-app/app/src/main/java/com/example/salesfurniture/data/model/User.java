package com.example.salesfurniture.data.model;

import com.google.gson.annotations.SerializedName;

public class User {
    private String id;
    private String name;
    private String email;
    private String phone;
    private String role; // "admin", "manager", "cashier"
    @SerializedName("avatar_url")
    private String avatarUrl;

    public User() {
        this.phone = "";
        this.avatarUrl = "";
    }

    public User(String id, String name, String email, String role) {
        this.id = id;
        this.name = name;
        this.email = email;
        this.phone = "";
        this.role = role;
    }

    public User(String id, String name, String email, String phone, String role) {
        this.id = id;
        this.name = name;
        this.email = email;
        this.phone = phone;
        this.role = role;
    }

    public String getId() { return id; }
    public void setId(String id) { this.id = id; }

    public String getName() { return name; }
    public void setName(String name) { this.name = name; }

    public String getEmail() { return email; }
    public void setEmail(String email) { this.email = email; }

    public String getPhone() { return phone; }
    public void setPhone(String phone) { this.phone = phone; }

    public String getRole() { return role; }
    public void setRole(String role) { this.role = role; }

    public String getAvatarUrl() { return avatarUrl != null ? avatarUrl : ""; }
    public void setAvatarUrl(String avatarUrl) { this.avatarUrl = avatarUrl != null ? avatarUrl : ""; }

    public boolean isAdmin() {
        return "admin".equalsIgnoreCase(role) || "manager".equalsIgnoreCase(role);
    }
}
