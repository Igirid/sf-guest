package main

import (
    "bufio"
    "context"
    "encoding/json"
    "flag"
    "fmt"
    "log"
    "os"
    "time"

    "github.com/DataDog/zstd"
    "go.mongodb.org/mongo-driver/bson"
    "go.mongodb.org/mongo-driver/mongo"
    "go.mongodb.org/mongo-driver/mongo/options"
    "go.mongodb.org/mongo-driver/mongo/writeconcern"
)

type AmenityGroup struct {
    GroupName        string   `json:"group_name" bson:"group_name"`
    Amenities        []string `json:"amenities" bson:"amenities"`
    NonFreeAmenities []string `json:"non_free_amenities" bson:"non_free_amenities"`
}

type DescriptionBlock struct {
    Title      string   `json:"title" bson:"title"`
    Paragraphs []string `json:"paragraphs" bson:"paragraphs"`
}

type Region struct {
    ID          int    `json:"id" bson:"id"`
    CountryCode string `json:"country_code" bson:"country_code"`
    IATA        string `json:"iata" bson:"iata"`
    Name        string `json:"name" bson:"name"`
    Type        string `json:"type" bson:"type"`
    TypeV2      string `json:"type_v2" bson:"type_v2"`
}

type Image struct {
    CategorySlug string `json:"category_slug" bson:"category_slug"`
    URL          string `json:"url" bson:"url"`
}

type RoomGroup struct {
    RoomGroupID   int      `json:"room_group_id" bson:"room_group_id"`
    Name          string   `json:"name" bson:"name"`
    RoomAmenities []string `json:"room_amenities,omitempty" bson:"room_amenities,omitempty"`
    Images        []string `json:"images,omitempty" bson:"images,omitempty"`
    ImagesExt     []Image  `json:"images_ext,omitempty" bson:"images_ext,omitempty"`
    RgExt         any      `json:"rg_ext,omitempty" bson:"rg_ext,omitempty"` // 🆕 added
}

type PolicyBlock struct {
    Title      string   `json:"title" bson:"title"`
    Paragraphs []string `json:"paragraphs" bson:"paragraphs"`
}

type ChildPolicy struct {
    AgeStart  int    `json:"age_start" bson:"age_start"`
    AgeEnd    int    `json:"age_end" bson:"age_end"`
    Currency  string `json:"currency" bson:"currency"`
    ExtraBed  string `json:"extra_bed" bson:"extra_bed"`
    Price     string `json:"price" bson:"price"`
}

type ChildMealPolicy struct {
    AgeStart  int    `json:"age_start" bson:"age_start"`
    AgeEnd    int    `json:"age_end" bson:"age_end"`
    Currency  string `json:"currency" bson:"currency"`
    Inclusion string `json:"inclusion" bson:"inclusion"`
    MealType  string `json:"meal_type" bson:"meal_type"`
    Price     string `json:"price" bson:"price"`
}

type CotPolicy struct {
    Amount    int    `json:"amount" bson:"amount"`
    Currency  string `json:"currency" bson:"currency"`
    Inclusion string `json:"inclusion" bson:"inclusion"`
    Price     string `json:"price" bson:"price"`
    PriceUnit string `json:"price_unit" bson:"price_unit"`
}

type DepositPolicy struct {
    Availability  string `json:"availability" bson:"availability"`
    Currency      string `json:"currency" bson:"currency"`
    DepositType   string `json:"deposit_type" bson:"deposit_type"`
    PaymentType   string `json:"payment_type" bson:"payment_type"`
    Price         string `json:"price" bson:"price"`
    PriceUnit     string `json:"price_unit" bson:"price_unit"`
    PricingMethod string `json:"pricing_method" bson:"pricing_method"`
}

type ExtraBedPolicy struct {
    Amount    int    `json:"amount" bson:"amount"`
    Currency  string `json:"currency" bson:"currency"`
    Inclusion string `json:"inclusion" bson:"inclusion"`
    Price     string `json:"price" bson:"price"`
    PriceUnit string `json:"price_unit" bson:"price_unit"`
}

type InternetPolicy struct {
    Currency     string `json:"currency" bson:"currency"`
    Inclusion    string `json:"inclusion" bson:"inclusion"`
    InternetType string `json:"internet_type" bson:"internet_type"`
    Price        string `json:"price" bson:"price"`
    PriceUnit    string `json:"price_unit" bson:"price_unit"`
    WorkArea     string `json:"work_area" bson:"work_area"`
}

type MealPolicy struct {
    Currency  string `json:"currency" bson:"currency"`
    Inclusion string `json:"inclusion" bson:"inclusion"`
    MealType  string `json:"meal_type" bson:"meal_type"`
    Price     string `json:"price" bson:"price"`
}

type NoShowPolicy struct {
    Availability string `json:"availability" bson:"availability"`
    DayPeriod    string `json:"day_period" bson:"day_period"`
    Time         string `json:"time" bson:"time"`
}

type ParkingPolicy struct {
    Currency      string `json:"currency" bson:"currency"`
    Inclusion     string `json:"inclusion" bson:"inclusion"`
    Price         string `json:"price" bson:"price"`
    PriceUnit     string `json:"price_unit" bson:"price_unit"`
    TerritoryType string `json:"territory_type" bson:"territory_type"`
}

type PetsPolicy struct {
    Currency  string `json:"currency" bson:"currency"`
    Inclusion string `json:"inclusion" bson:"inclusion"`
    PetsType  string `json:"pets_type" bson:"pets_type"`
    Price     string `json:"price" bson:"price"`
    PriceUnit string `json:"price_unit" bson:"price_unit"`
}

type ShuttlePolicy struct {
    Currency        string `json:"currency" bson:"currency"`
    DestinationType string `json:"destination_type" bson:"destination_type"`
    Inclusion       string `json:"inclusion" bson:"inclusion"`
    Price           string `json:"price" bson:"price"`
    ShuttleType     string `json:"shuttle_type" bson:"shuttle_type"`
}

type VisaPolicy struct {
    VisaSupport string `json:"visa_support" bson:"visa_support"`
}

type MetaPolicyStructType struct {
    AddFee           []interface{}     `json:"add_fee" bson:"add_fee"`
    CheckInCheckOut  []interface{}     `json:"check_in_check_out" bson:"check_in_check_out"`
    Children         []ChildPolicy     `json:"children" bson:"children"`
    ChildrenMeal     []ChildMealPolicy `json:"children_meal" bson:"children_meal"`
    Cot             []CotPolicy       `json:"cot" bson:"cot"`
    Deposit         []DepositPolicy   `json:"deposit" bson:"deposit"`
    ExtraBed        []ExtraBedPolicy  `json:"extra_bed" bson:"extra_bed"`
    Internet        []InternetPolicy  `json:"internet" bson:"internet"`
    Meal            []MealPolicy      `json:"meal" bson:"meal"`
    NoShow          NoShowPolicy      `json:"no_show" bson:"no_show"`
    Parking         []ParkingPolicy   `json:"parking" bson:"parking"`
    Pets            []PetsPolicy      `json:"pets" bson:"pets"`
    Shuttle         []ShuttlePolicy   `json:"shuttle" bson:"shuttle"`
    Visa            VisaPolicy        `json:"visa" bson:"visa"`
    OtherPolicies   map[string]interface{} `json:"-" bson:",inline"` // This will catch any undefined policy types
}

type GeoJSONPoint struct {
    Type        string    `bson:"type" json:"type"`
    Coordinates []float64 `bson:"coordinates" json:"coordinates"`
}

type Hotel struct {
    ID              string             `json:"id" bson:"id"`
    HID             int                `json:"hid" bson:"hid"`
    Name            string             `json:"name" bson:"name"`
    Address         string             `json:"address" bson:"address"`
    Latitude        float64            `json:"latitude" bson:"latitude"`
    Longitude       float64            `json:"longitude" bson:"longitude"`
    Phone           string             `json:"phone,omitempty" bson:"phone,omitempty"`
    Email           string             `json:"email,omitempty" bson:"email,omitempty"`
    StarRating      int                `json:"star_rating,omitempty" bson:"star_rating,omitempty"`
    AmenityGroups   []AmenityGroup     `json:"amenity_groups,omitempty" bson:"amenity_groups,omitempty"`
    Description     []DescriptionBlock `json:"description_struct,omitempty" bson:"description_struct,omitempty"`
    Deleted         bool               `json:"deleted" bson:"deleted"`
    IsClosed        bool               `json:"is_closed,omitempty" bson:"is_closed,omitempty"`
    Region          Region             `json:"region,omitempty" bson:"region,omitempty"`
    SerpFilters     []string           `json:"serp_filters,omitempty" bson:"serp_filters,omitempty"`
    CheckInTime     string             `json:"check_in_time,omitempty" bson:"check_in_time,omitempty"`
    CheckOutTime    string             `json:"check_out_time,omitempty" bson:"check_out_time,omitempty"`
    Kind            string             `json:"kind,omitempty" bson:"kind,omitempty"`
    PostalCode      string             `json:"postal_code,omitempty" bson:"postal_code,omitempty"`
    HotelChain      string             `json:"hotel_chain,omitempty" bson:"hotel_chain,omitempty"`
    FrontDeskStart  string             `json:"front_desk_time_start,omitempty" bson:"front_desk_time_start,omitempty"`
    FrontDeskEnd    string             `json:"front_desk_time_end,omitempty" bson:"front_desk_time_end,omitempty"`
    StarCertificate interface{}        `json:"star_certificate,omitempty" bson:"star_certificate,omitempty"`
    ImagesExt       []Image            `json:"images_ext,omitempty" bson:"images_ext,omitempty"`
    ImagesByCategory map[string][]string `bson:"images_by_category,omitempty"`
    RoomGroups      []RoomGroup        `json:"room_groups,omitempty" bson:"room_groups,omitempty"`
    PolicyStruct    []PolicyBlock      `json:"policy_struct,omitempty" bson:"policy_struct,omitempty"`
    MetaPolicyStruct *MetaPolicyStructType `json:"metapolicy_struct,omitempty" bson:"metapolicy_struct,omitempty"`
    MetaPolicyExtraInfo string            `json:"metapolicy_extra_info,omitempty" bson:"metapolicy_extra_info,omitempty"`
    Location        *GeoJSONPoint      `bson:"location,omitempty" json:"location,omitempty"`
}

func main() {
    filePath := flag.String("file", "", "Path to .zst hotel dump file")
    startLine := flag.Int("start", 0, "Start line (inclusive)")
    endLine := flag.Int("end", 0, "End line (exclusive, 0 = unlimited)")
    flag.Parse()

    if *filePath == "" || *startLine < 0 {
        fmt.Println("Usage: hoteldump --file=path/to/dump.zst --start=0 --end=100000")
        os.Exit(1)
    }

    importRange(*filePath, *startLine, *endLine)
}

func importRange(filePath string, startLine, endLine int) {
    logFile, _ := os.OpenFile(fmt.Sprintf("import_log_%d_%d.txt", startLine, endLine), os.O_CREATE|os.O_WRONLY|os.O_APPEND, 0644)
    defer logFile.Close()
    log.SetOutput(logFile)

    clientOpts := options.Client().
        ApplyURI("mongodb+srv://gbollyjay825:FvBrZWBH00xkkDlW@test-db.lbm22.mongodb.net/?retryWrites=true&w=majority&appName=test-db").
        SetWriteConcern(writeconcern.New(writeconcern.W(1))).
        SetMaxPoolSize(50).
        SetMinPoolSize(5).
        SetServerSelectionTimeout(10 * time.Second).
        SetSocketTimeout(30 * time.Second)

    ctx := context.Background()
    client, err := mongo.Connect(ctx, clientOpts)
    if err != nil {
        log.Fatalf("MongoDB connection error: %v", err)
    }
    defer client.Disconnect(ctx)

    db := client.Database("stayfindar_services_ext")
    hotelsColl := db.Collection("hotels")

    file, err := os.Open(filePath)
    if err != nil {
        log.Fatalf("Failed to open dump file: %v", err)
    }
    defer file.Close()

    reader := zstd.NewReader(file)
    defer reader.Close()

    scanner := bufio.NewScanner(reader)
    const maxBufSize = 10 * 1024 * 1024
    scanner.Buffer(make([]byte, maxBufSize), maxBufSize)

    var batch []mongo.WriteModel
    const batchSize = 100
    count, processed, skipped := 0, 0, 0
    line := 0

    for scanner.Scan() {
        line++
        if line < startLine {
            continue
        }
        if endLine > 0 && line >= endLine {
            break
        }

        var hotel Hotel
        if err := json.Unmarshal(scanner.Bytes(), &hotel); err != nil {
            log.Printf("🚫 Line %d invalid JSON: %v", line, err)
            skipped++
            continue
        }

        // Debug logging for meta policies
        if hotel.MetaPolicyStruct != nil {
            policies := []string{}
            if len(hotel.MetaPolicyStruct.Children) > 0 { policies = append(policies, "children") }
            if len(hotel.MetaPolicyStruct.ChildrenMeal) > 0 { policies = append(policies, "children_meal") }
            if len(hotel.MetaPolicyStruct.Cot) > 0 { policies = append(policies, "cot") }
            if len(hotel.MetaPolicyStruct.Deposit) > 0 { policies = append(policies, "deposit") }
            if len(hotel.MetaPolicyStruct.ExtraBed) > 0 { policies = append(policies, "extra_bed") }
            if len(hotel.MetaPolicyStruct.Internet) > 0 { policies = append(policies, "internet") }
            if len(hotel.MetaPolicyStruct.Meal) > 0 { policies = append(policies, "meal") }
            if len(hotel.MetaPolicyStruct.Parking) > 0 { policies = append(policies, "parking") }
            if len(hotel.MetaPolicyStruct.Pets) > 0 { policies = append(policies, "pets") }
            if len(hotel.MetaPolicyStruct.Shuttle) > 0 { policies = append(policies, "shuttle") }
            
            // Log any other policy types we find
            for k := range hotel.MetaPolicyStruct.OtherPolicies {
                policies = append(policies, fmt.Sprintf("other:%s", k))
            }
            
            if len(policies) > 0 {
                log.Printf("📋 Hotel %s has policies: %v", hotel.ID, policies)
            }
        }

        if hotel.MetaPolicyExtraInfo != "" {
            log.Printf("📝 Line %d has MetaPolicyExtraInfo: %s", line, hotel.MetaPolicyExtraInfo)
        }

        if hotel.ID == "" || hotel.HID == 0 {
            log.Printf("⚠️ Line %d missing ID or HID", line)
            skipped++
            continue
        }

        if hotel.Latitude != 0 && hotel.Longitude != 0 {
            hotel.Location = &GeoJSONPoint{
                Type:        "Point",
                Coordinates: []float64{hotel.Longitude, hotel.Latitude},
            }
        }

        imagesByCategory := make(map[string][]string)
        for _, img := range hotel.ImagesExt {
            imagesByCategory[img.CategorySlug] = append(imagesByCategory[img.CategorySlug], img.URL)
        }
        hotel.ImagesByCategory = imagesByCategory

        model := mongo.NewUpdateOneModel().
            SetFilter(bson.M{"region.id": hotel.Region.ID, "id": hotel.ID, "hid": hotel.HID}).
            SetUpdate(bson.M{"$set": hotel}).
            SetUpsert(true)

        // Add debug logging for MongoDB operation
        if hotel.MetaPolicyStruct != nil || hotel.MetaPolicyExtraInfo != "" {
            log.Printf("🔄 Upserting hotel %s with meta policies (struct: %v, extra: %v)", 
                hotel.ID, 
                hotel.MetaPolicyStruct != nil,
                hotel.MetaPolicyExtraInfo != "")
        }

        batch = append(batch, model)
        count++
        processed++

        if count >= batchSize {
            success := bulkWriteWithRetry(ctx, hotelsColl, batch, line)
            if success {
                count = 0
                batch = batch[:0]
            }
        }
    }

    if len(batch) > 0 {
        bulkWriteWithRetry(ctx, hotelsColl, batch, line)
    }

    if err := scanner.Err(); err != nil {
        log.Fatalf("Scanner error: %v", err)
    }

    log.Printf("✅ Range import completed: processed=%d skipped=%d", processed, skipped)
}

func bulkWriteWithRetry(ctx context.Context, coll *mongo.Collection, batch []mongo.WriteModel, line int) bool {
    maxRetries := 3
    for attempt := 1; attempt <= maxRetries; attempt++ {
        writeCtx, cancel := context.WithTimeout(ctx, 30*time.Second)
        defer cancel()

        _, err := coll.BulkWrite(writeCtx, batch, options.BulkWrite().SetOrdered(false))
        if err == nil {
            log.Printf("✅ BulkWrite committed %d documents (ending at line %d)", len(batch), line)
            return true
        }

        log.Printf("⚠️ BulkWrite attempt %d failed at line %d: %v", attempt, line, err)
        time.Sleep(5 * time.Second)
    }

    log.Printf("❌ BulkWrite permanently failed at line %d after retries", line)
    return false
}
