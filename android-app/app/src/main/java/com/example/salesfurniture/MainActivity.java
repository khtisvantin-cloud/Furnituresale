package com.example.salesfurniture;

import android.os.Bundle;

import androidx.activity.ComponentActivity;

import com.example.salesfurniture.ui.MainComposeContentKt;

public class MainActivity extends ComponentActivity {

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        MainComposeContentKt.setAppContent(this);
    }
}
