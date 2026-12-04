// 2DO sign
//
string version = "1.0.0";
//
// Writes a text on faces of the prim, the parcel name by default (name band of a bus stop, door sign...).
// The image is drawn by the 2do.directory API (the renderer of the 2DO board), so no font is needed
// on the simulator.
//
// Licence: GPLv3
// © 2026 Gudule Lapointe <gudule@speculoos.world>
//	Rendering adapted from the 2DO board

////////////////////////////
// The following functions must be enabled in the OpenSimulator [OSSL] section.
//	osGetNotecard
//	osSetDynamicTextureURLBlendFace

////////////////////////////
// DO NOT MODIFY VALUES HERE
// They would be overridden by updates
// Instead, update the "Configuration" notecard inside the prim

integer DEBUG = FALSE;

string text = "";			// Empty: the name of the parcel
string fontName = "Roboto";	// Font of the API server
string fontColor = "C8A05A";
string backgroundColor = "22252C";
float textSize = 0.6;		// Text height, share of the face height
integer textureSize = 1024;	// Longest side of the texture, the other one follows the face ratio
list activeSides = [ 1, 3 ];	// Front and back of a flat box
float ratio = 0.0;			// Face width/height, 0.0 to read it from the prim size
float refreshTime = 600;	// Seconds between parcel name checks
string apiURL = "https://2do.directory/api/v3";

// ========================
// internals, do not modify

string configFile = "Configuration";
string shownText;

debug(string message)
{
	if(DEBUG) llOwnerSay("/me (debug): " + message);
}

integer boolean(string val)
{
	if(llToUpper(val) == "TRUE" | llToUpper(val) == "YES" | (integer)val == TRUE) return TRUE;
	return FALSE;
}

getConfig()
{
	if(llGetInventoryType(configFile) != INVENTORY_NOTECARD) return;
	list lines = llParseString2List(osGetNotecard(configFile), ["\n"], []);
	integer i;
	for (i = 0; i < llGetListLength(lines); i++)
	{
		list parse = llParseStringKeepNulls(llList2String(lines, i), ["="], []);
		string var = llToLower(llDumpList2String(llParseString2List(llStringTrim(llList2String(parse, 0), STRING_TRIM), ["_"], []), ""));
		string val = llStringTrim(llDumpList2String(llList2List(parse, 1, -1), "="), STRING_TRIM);

		if (var == "text") text = val;
		else if (var == "fontname" && val != "") fontName = val;
		else if (var == "fontcolor" && val != "") fontColor = val;
		else if (var == "backgroundcolor" && val != "") backgroundColor = val;
		else if (var == "textsize" && val != "") textSize = (float)val;
		else if (var == "texturesize" && val != "") textureSize = (integer)val;
		else if (var == "ratio" && val != "") ratio = (float)val;
		else if (var == "refreshtime" && val != "") refreshTime = (float)val;
		else if (var == "apiurl" && val != "") apiURL = val;
		else if (var == "debug") DEBUG = boolean(val);
		else if (var == "activesides" && val != "") {
			list sides = llParseString2List(val, [",", "[", "]", " "], []);
			activeSides = [];
			integer s;
			for (s = 0; s < llGetListLength(sides); ++s) activeSides += [llList2Integer(sides, s)];
		}
	}
}

float getFaceRatio(integer face)
{
	if (ratio > 0) return ratio;
	if (llList2Integer(llGetPrimitiveParams([PRIM_TYPE]), 0) == PRIM_TYPE_BOX) {
		vector scale = llGetScale();
		if (face == 0 || face == 5) return scale.x / scale.y;	// top, bottom
		if (face == 1 || face == 3) return scale.x / scale.z;	// front, back
		if (face == 2 || face == 4) return scale.y / scale.z;	// left, right
	}
	return 1.0;
}

// Smallest power of two from 32 up to textureSize that holds `pixels`
integer textureSide(float pixels)
{
	integer side = 32;
	while (side < pixels && side < textureSize) side = side * 2;
	return side;
}

string currentText()
{
	if (text != "") return text;
	return llList2String(llGetParcelDetails(llGetPos(), [PARCEL_DETAILS_NAME]), 0);
}

// The board image of the API holds only its bottom banner, stretched on the whole canvas
render()
{
	shownText = currentText();
	debug("render " + shownText);
	integer i;
	for (i = 0; i < llGetListLength(activeSides); i++)
	{
		integer face = llList2Integer(activeSides, i);
		float faceRatio = getFaceRatio(face);
		integer texW = textureSize;
		integer texH = textureSize;
		if (faceRatio > 1) texH = textureSide(textureSize / faceRatio);
		else texW = textureSide(textureSize * faceRatio);

		// Canvas of the API: the texture stretched to the face ratio, drawn at 512 px wide then scaled
		float renderRatio = faceRatio * texH / texW;
		float canvasW = texW;
		float canvasH = texH;
		if (renderRatio > 1) canvasW = texW * renderRatio;
		else canvasH = texH / renderRatio;
		float scale = 1.0;
		if (canvasW > 512) scale = canvasW / 512;

		// Text height from the face, smaller when a long text would not fit the width
		float size = canvasH * textSize;
		float widest = canvasW * 0.85 / (0.6 * llStringLength(shownText) + 0.01);
		if (widest < size) size = widest;

		list args = [
			"width=" + (string)texW,
			"height=" + (string)texH,
			"ratio=" + (string)renderRatio,
			"logo=none",
			"font=" + llEscapeURL(fontName),
			"font-size=" + (string)(size / scale),
			"color=" + llEscapeURL(fontColor),
			"background=" + llEscapeURL(backgroundColor),
			"banner-background=" + llEscapeURL(backgroundColor),
			"separator-color=" + llEscapeURL(backgroundColor),
			"banner-height=" + (string)(canvasH / scale),
			"banner-label=" + llEscapeURL(shownText)
		];
		string url = apiURL + "/events/board.png?" + llDumpList2String(args, "&");
		debug("face " + (string)face + " " + url);
		osSetDynamicTextureURLBlendFace("", "image", url, "width:" + (string)texW + ",height:" + (string)texH, TRUE, 2, 0, 255, face);
	}
}

default
{
	state_entry()
	{
		getConfig();
		render();
		llSetTimerEvent(refreshTime);
	}

	on_rez(integer start_param)
	{
		llResetScript();
	}

	changed(integer change)
	{
		if (change & (CHANGED_INVENTORY | CHANGED_OWNER)) llResetScript();
		if (change & (CHANGED_SCALE | CHANGED_REGION_START)) render();
	}

	touch_start(integer n)
	{
		if (llDetectedKey(0) == llGetOwner()) render();
	}

	timer()
	{
		if (currentText() != shownText) render();
	}
}
