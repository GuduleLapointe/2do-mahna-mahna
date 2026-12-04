// 2DO parcel name sign
//
string version = "1.1.1";
//
// Name it "2DO parcel name sign 1.1.1" in the inventory: automatic updates read the version from the name.
//
// Writes the name of the parcel (and of the region, when it differs) on faces of the prim: name band of a bus
// stop, door sign...
// The image is drawn by the 2do.directory API (the renderer of the 2DO board), so no font is needed
// on the simulator.
//
// Licence: GPLv3
// © 2026 Gudule Lapointe <gudule@speculoos.world>
//	Rendering adapted from the 2DO board

////////////////////////////
// The following functions must be enabled in the OpenSimulator [OSSL] section.
//	osGetGridLoginURI
//	osGetNotecard
//	osSetDynamicTextureURLBlendFace

////////////////////////////
// DO NOT MODIFY VALUES HERE
// They would be overridden by updates
// Instead, update the "Configuration" notecard inside the prim

integer DEBUG = FALSE;

string fontName = "Lexend-Regular";	// Font of the API server
string fontColor = "C8A05A";
string backgroundColor = "22252C";
float textSize = 0.6;		// Text height, share of the face height
integer textureSize = 1024;	// Side of the square texture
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

// ==========================
// Automatic updates provider

string scrupURL = ""; // Leave empty to use API update server
integer scrupAllowUpdates = TRUE; // set to FALSE only for debugging
integer scrupSayVersion = TRUE; // announces version to owner after start or update
integer scrupPin = 56748;
string scrupRequestID; // set dynamically, used in http_response handler

scrup(integer enable) {
	// Uncomment the loginURI for your platform, comment or delete the other
	string loginURI = osGetGridLoginURI();  // If in OpenSimulator
	// string loginURI = "secondlife://";   // If in Second Life

	string scrupVersion = "1.2.0";

	if(scrupURL == "" && apiURL != "") {
		scrupURL = apiURL + "/scrup";
	}
	if (loginURI == "" || scrupURL == "" || !scrupAllowUpdates || !enable) {
		if (loginURI == "") llOwnerSay("loginURI not set, auto-updates disabled");
		else if (scrupURL == "") llOwnerSay("scrupURL not set, auto-updates disabled");
		llSetRemoteScriptAccessPin(0);
		return;
	}

	debug("scrupURL: " + scrupURL);
	debug(llGetScriptName() + " stored version: " + version);

	// Detect API style: legacy (.php URL uses POST body params) vs REST (path-based)
	string clientEndpoint;
	string scriptname;
	string scriptnameVersion = "";

	list extraParams;
	if (llSubStringIndex(scrupURL, ".php") >= 0) {
		clientEndpoint = scrupURL;
		extraParams = ["action=register", "type=client"];
	} else {
		clientEndpoint = scrupURL + "/register/client";
		extraParams = [];
	}

	// Extract version from script name (first token matching x.y.z[-suffix])

	list parts = llParseString2List(llGetScriptName(), [" "], []);
	integer i;
	for (i = 1; i < llGetListLength(parts); i++) {
		string part = llList2String(parts, i);
		string main = llList2String(llParseString2List(part, ["-"], []), 0);
		if (llGetListLength(llParseString2List(main, ["."], [])) > 1
		&& llGetListLength(llParseString2List(main, [".", 0,1,2,3,4,5,6,7,8,9], [])) == 0) {
			scriptnameVersion = part;
			scriptname = llDumpList2String(llList2List(parts, 0, i - 1), " ");
			jump versionFound;
		}
	}
	scrupAllowUpdates = FALSE;
	llSetRemoteScriptAccessPin(0);
	return;

	@versionFound;

	debug(scriptname + " version from name: " + scriptnameVersion);
	if(version != "" && version != scriptnameVersion) {
		llOwnerSay("Inventory name does not match the inside version. To avoid update conflicts,"
			+ "\nyou should rename \"" + llGetScriptName() + "\" as \"" + scriptname + " " + version + "\""
		);
	}

	// After an update, announce version and delete any older copy in inventory
	if (llGetStartParameter() == scrupPin) {
		if (scrupSayVersion || DEBUG) llOwnerSay(scriptname + " found version " + version);
		scrupSayVersion = FALSE;
		i = 0; do {
			string found = llGetInventoryName(INVENTORY_SCRIPT, i);
			if (found != llGetScriptName() && llSubStringIndex(found, scriptname + " ") == 0) {
				llOwnerSay("removing previous version '" + found + "'");
				llRemoveInventory(found);
			}
		} while (i++ < llGetInventoryNumber(INVENTORY_SCRIPT) - 1);
	}

	list params = [
		"loginURI=" + loginURI,
		"linkkey=" + (string)llGetKey(),
		"scriptname=" + scriptname,
		"pin=" + (string)scrupPin,
		"version=" + version,
		"scrupVersion=" + scrupVersion
	] + extraParams;
	scrupRequestID = llHTTPRequest(
		clientEndpoint,
		[HTTP_METHOD, "POST", HTTP_MIMETYPE, "application/x-www-form-urlencoded"],
		llDumpList2String(params, "&")
	);
	llSetRemoteScriptAccessPin(scrupPin);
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

		if (var == "fontname" && val != "") fontName = val;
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

// "Parcel, Region", or one of them when the other is empty or the same
string currentText()
{
	string parcel = llList2String(llGetParcelDetails(llGetPos(), [PARCEL_DETAILS_NAME]), 0);
	string region = llGetRegionName();
	if (parcel == "") return region;
	if (region != "" && region != parcel) return parcel + ", " + region;
	return parcel;
}

// The board image of the API holds only its bottom banner, stretched on the whole canvas: the text drawn in the
// middle of a square texture (the simulator makes every URL image square), of which the face shows only the
// strip that has its own proportions, so the whole resolution goes to the text
render()
{
	shownText = currentText();
	debug("render " + shownText);
	integer i;
	for (i = 0; i < llGetListLength(activeSides); i++)
	{
		integer face = llList2Integer(activeSides, i);
		float faceRatio = getFaceRatio(face);
		vector repeats = <1.0, 1.0, 0.0>;
		if (faceRatio > 1) repeats.y = 1.0 / faceRatio;
		else repeats.x = faceRatio;
		float stripW = textureSize * repeats.x;
		float stripH = textureSize * repeats.y;

		// Text height from the strip, smaller when a long text would not fit its width
		float size = stripH * textSize;
		float widest = stripW * 0.85 / (0.6 * llStringLength(shownText) + 0.01);
		if (widest < size) size = widest;

		// The API scales sizes given for a 512 px wide canvas
		float scale = 1.0;
		if (textureSize > 512) scale = textureSize / 512.0;

		list args = [
			"width=" + (string)textureSize,
			"height=" + (string)textureSize,
			"ratio=1",
			"logo=none",
			"font=" + llEscapeURL(fontName),
			"font-size=" + (string)(size / scale),
			"color=" + llEscapeURL(fontColor),
			"background=" + llEscapeURL(backgroundColor),
			"banner-background=" + llEscapeURL(backgroundColor),
			"separator-color=" + llEscapeURL(backgroundColor),
			// A banner a bit taller than the canvas: the API sets the text low, this centres its capitals
			"banner-height=" + (string)((textureSize + 0.31 * size) / scale),
			"banner-label=" + llEscapeURL(shownText)
		];
		string url = apiURL + "/events/board.png?" + llDumpList2String(args, "&");
		debug("face " + (string)face + " " + url);
		// White face (the texture is multiplied by its color), showing the middle strip of the texture
		llSetLinkPrimitiveParamsFast(LINK_THIS, [
			PRIM_COLOR, face, <1.0, 1.0, 1.0>, 1.0,
			PRIM_TEXTURE, face, TEXTURE_BLANK, repeats, ZERO_VECTOR, 0.0
		]);
		osSetDynamicTextureURLBlendFace("", "image", url, "width:" + (string)textureSize + ",height:" + (string)textureSize, FALSE, 2, 0, 255, face);
	}
}

default
{
	state_entry()
	{
		scrup(ACTIVE);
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
		if (change & CHANGED_OWNER || (change & CHANGED_INVENTORY && llGetStartParameter() != scrupPin)) llResetScript();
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
